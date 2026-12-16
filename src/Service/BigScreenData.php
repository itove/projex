<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Project;
use App\Entity\ProjectProgressReport;
use App\Enum\FundingSource;
use App\Enum\ProjectNature;
use App\Enum\ProjectProgressReportStatus;
use App\Enum\ProjectStatus;
use App\Enum\ProjectTaskStatus;
use App\Repository\ProjectProgressReportRepository;
use App\Repository\ProjectRepository;
use App\Repository\ProjectTaskRepository;
use App\Service\Lifecycle\ProjectLifecycleStageRegistry;

final class BigScreenData
{
    public function __construct(
        private readonly ProjectRepository $projectRepository,
        private readonly ProjectDisplayService $displayService,
        private readonly ProjectLifecycleStageRegistry $stageRegistry,
        private readonly ProjectTaskRepository $taskRepository,
        private readonly ProjectProgressReportRepository $progressReportRepository,
    ) {}

    public function getSummary(): array
    {
        /** @var Project[] $projects */
        $projects = $this->projectRepository->createQueryBuilder('p')
            ->leftJoin('p.org', 'o')
            ->addSelect('o')
            ->leftJoin('p.projectType', 'pt')
            ->addSelect('pt')
            ->orderBy('p.budget', 'DESC')
            ->getQuery()
            ->getResult();

        $totalProjects = count($projects);
        $inProgressCount = 0;
        $completedCount = 0;
        $closedCount = 0;
        $cancelledCount = 0;
        $totalBudgetYuan = 0.0;
        $progressSum = 0;
        $overdueProjectCount = 0;
        $reportOverdueCount = 0;
        $overdueTaskCount = 0;

        $stageDefinitions = $this->stageRegistry->all();
        $stageBuckets = [];
        foreach ($stageDefinitions as $def) {
            $stageBuckets[$def->key] = [
                'key' => $def->key,
                'label' => $def->name,
                'count' => 0,
                'budgetYuan' => 0.0,
            ];
        }

        $fundingBuckets = [];
        foreach (FundingSource::cases() as $fs) {
            $fundingBuckets[$fs->value] = [
                'key' => $fs->value,
                'label' => $fs->label(),
                'count' => 0,
                'budgetYuan' => 0.0,
            ];
        }

        $natureBuckets = [];
        foreach (ProjectNature::cases() as $pn) {
            $natureBuckets[$pn->value] = [
                'key' => $pn->value,
                'label' => $pn->label(),
                'count' => 0,
                'budgetYuan' => 0.0,
            ];
        }

        $reportStatusCounts = [
            ProjectProgressReportStatus::NORMAL->value => ['key' => 'normal', 'label' => '正常', 'count' => 0],
            ProjectProgressReportStatus::AT_RISK->value => ['key' => 'at_risk', 'label' => '预警', 'count' => 0],
            ProjectProgressReportStatus::DELAYED->value => ['key' => 'delayed', 'label' => '滞后', 'count' => 0],
        ];

        $orgBuckets = [];
        $typeBuckets = [];
        $overdueProjects = [];
        $featured = [];

        foreach ($projects as $project) {
            $budgetYuan = (float) ($project->getBudget() ?? 0);
            $totalBudgetYuan += $budgetYuan;

            $status = $project->getStatus();
            if ($status === ProjectStatus::COMPLETED) {
                $completedCount++;
            } elseif ($status === ProjectStatus::CANCELLED) {
                $cancelledCount++;
            } elseif ($status !== ProjectStatus::DRAFT) {
                $inProgressCount++;
            }

            if ($this->displayService->isProjectClosed($project)) {
                $closedCount++;
            }

            $overallProgress = $this->displayService->getOverallProgressPercentage($project);
            $progressSum += $overallProgress;

            $stageNumber = $this->displayService->getLifecycleStageNumber($project);
            if ($stageNumber > 0 && isset($stageDefinitions[$stageNumber - 1])) {
                $stageKey = $stageDefinitions[$stageNumber - 1]->key;
                $stageBuckets[$stageKey]['count']++;
                $stageBuckets[$stageKey]['budgetYuan'] += $budgetYuan;
            }

            $funding = $project->getFundingSource();
            if ($funding !== null && isset($fundingBuckets[$funding->value])) {
                $fundingBuckets[$funding->value]['count']++;
                $fundingBuckets[$funding->value]['budgetYuan'] += $budgetYuan;
            }

            $nature = $project->getProjectNature();
            if ($nature !== null && isset($natureBuckets[$nature->value])) {
                $natureBuckets[$nature->value]['count']++;
                $natureBuckets[$nature->value]['budgetYuan'] += $budgetYuan;
            }

            $isOverdue = $project->isOverdue();
            if ($isOverdue) {
                $overdueProjectCount++;
                $overdueProjects[] = [
                    'id' => $project->getId(),
                    'projectNumber' => (string) ($project->getProjectNumber() ?? ''),
                    'projectName' => (string) $project->getProjectName(),
                    'orgName' => (string) ($project->getOrg()?->getName() ?? ''),
                    'currentStageLabel' => $this->displayService->getCurrentStageLabel($project),
                    'overdueDays' => $project->getOverdueDays(),
                    'overallProgress' => $overallProgress,
                    'leaderName' => (string) ($project->getLeaderName() ?? ''),
                ];
            }

            $ptypeName = (string) ($project->getProjectType()?->getName() ?? '未分类');
            if (!isset($typeBuckets[$ptypeName])) {
                $typeBuckets[$ptypeName] = ['name' => $ptypeName, 'count' => 0, 'budgetYuan' => 0.0];
            }
            $typeBuckets[$ptypeName]['count']++;
            $typeBuckets[$ptypeName]['budgetYuan'] += $budgetYuan;

            if ($this->displayService->isProgressReportOverdue($project)) {
                $reportOverdueCount++;
            }

            $projectId = $project->getId();
            if ($projectId !== null) {
                $overdueTaskCount += $this->taskRepository->countOverdueByProject($projectId);
            }

            $recentReports = $this->progressReportRepository->findRecentByProject($project, 1);
            $latestTag = 'normal';
            if (!empty($recentReports) && $recentReports[0] instanceof ProjectProgressReport) {
                $tag = $recentReports[0]->getStatusTag();
                if ($tag !== null && isset($reportStatusCounts[$tag->value])) {
                    $reportStatusCounts[$tag->value]['count']++;
                    $latestTag = $tag->value;
                }
            }

            $org = $project->getOrg();
            if ($org !== null) {
                $orgId = (int) $org->getId();
                if (!isset($orgBuckets[$orgId])) {
                    $orgBuckets[$orgId] = [
                        'id' => $orgId,
                        'name' => (string) $org->getName(),
                        'orgCode' => (string) ($org->getOrgCode() ?? ''),
                        'projectCount' => 0,
                        'inProgressCount' => 0,
                        'overdueCount' => 0,
                        'budgetYuan' => 0.0,
                    ];
                }
                $orgBuckets[$orgId]['projectCount']++;
                if ($status !== ProjectStatus::COMPLETED && $status !== ProjectStatus::CANCELLED && $status !== ProjectStatus::DRAFT) {
                    $orgBuckets[$orgId]['inProgressCount']++;
                }
                if ($isOverdue) {
                    $orgBuckets[$orgId]['overdueCount']++;
                }
                $orgBuckets[$orgId]['budgetYuan'] += $budgetYuan;
            }

            if (count($featured) < 8) {
                $featured[] = [
                    'id' => $project->getId(),
                    'projectNumber' => (string) ($project->getProjectNumber() ?? ''),
                    'projectName' => (string) $project->getProjectName(),
                    'orgName' => (string) ($org?->getName() ?? ''),
                    'budgetWan' => round($budgetYuan / 10000.0, 2),
                    'currentStageLabel' => $this->displayService->getCurrentStageLabel($project),
                    'overallProgress' => $overallProgress,
                    'constructionProgress' => $this->displayService->getProgressPercentage($project) ?? 0,
                    'statusTag' => $latestTag,
                    'isOverdue' => $isOverdue,
                    'overdueDays' => $project->getOverdueDays(),
                    'leaderName' => (string) ($project->getLeaderName() ?? ''),
                ];
            }
        }

        $atRiskOrDelayedCount = $reportStatusCounts['at_risk']['count'] + $reportStatusCounts['delayed']['count'];

        $organizations = array_map(static fn (array $o): array => [
            'id' => $o['id'],
            'name' => $o['name'],
            'orgCode' => $o['orgCode'],
            'projectCount' => $o['projectCount'],
            'inProgressCount' => $o['inProgressCount'],
            'overdueCount' => $o['overdueCount'],
            'budgetWan' => round($o['budgetYuan'] / 10000.0, 2),
        ], array_values($orgBuckets));
        usort($organizations, static fn (array $a, array $b): int => $b['budgetWan'] <=> $a['budgetWan']);
        usort($overdueProjects, static fn (array $a, array $b): int => $b['overdueDays'] <=> $a['overdueDays']);

        $byProjectType = array_map(static fn (array $t): array => [
            'name' => $t['name'],
            'count' => $t['count'],
            'budgetWan' => round($t['budgetYuan'] / 10000.0, 2),
        ], array_values($typeBuckets));
        usort($byProjectType, static fn (array $a, array $b): int => $b['budgetWan'] <=> $a['budgetWan']);

        $taskStatusRows = $this->taskRepository->createQueryBuilder('t')
            ->select('t.status AS st, COUNT(t.id) AS cnt')
            ->groupBy('t.status')
            ->getQuery()
            ->getArrayResult();
        $taskCounts = ['pending' => 0, 'in_progress' => 0, 'done' => 0, 'cancelled' => 0];
        foreach ($taskStatusRows as $tr) {
            $stVal = $tr['st'] instanceof ProjectTaskStatus ? $tr['st']->value : (string) $tr['st'];
            if (isset($taskCounts[$stVal])) {
                $taskCounts[$stVal] = (int) $tr['cnt'];
            }
        }
        $taskTotal = $taskCounts['pending'] + $taskCounts['in_progress'] + $taskCounts['done'];
        $taskSummary = [
            'total' => $taskTotal,
            'pending' => $taskCounts['pending'],
            'inProgress' => $taskCounts['in_progress'],
            'done' => $taskCounts['done'],
            'overdue' => $overdueTaskCount,
            'completionRate' => $taskTotal > 0 ? round(($taskCounts['done'] / $taskTotal) * 100, 1) : 0.0,
        ];

        $alerts = array_values(array_filter([
            ['code' => 'overdue_projects', 'level' => 'high', 'label' => '项目计划工期逾期', 'count' => $overdueProjectCount, 'unit' => '个'],
            ['code' => 'at_risk_projects', 'level' => 'high', 'label' => '进展预警/滞后项目', 'count' => $atRiskOrDelayedCount, 'unit' => '个'],
            ['code' => 'report_overdue', 'level' => 'medium', 'label' => '进度报告未按期填报', 'count' => $reportOverdueCount, 'unit' => '个'],
            ['code' => 'overdue_tasks', 'level' => 'medium', 'label' => '项目任务逾期', 'count' => $overdueTaskCount, 'unit' => '项'],
        ], static fn (array $a): bool => $a['count'] > 0));

        return [
            'source' => 'projex',
            'generatedAt' => (new \DateTimeImmutable())->format(\DateTimeInterface::ATOM),
            'kpis' => [
                'totalProjects' => $totalProjects,
                'inProgressCount' => $inProgressCount,
                'completedCount' => $completedCount,
                'closedCount' => $closedCount,
                'cancelledCount' => $cancelledCount,
                'completionRate' => $totalProjects > 0 ? round(($completedCount / $totalProjects) * 100, 1) : 0.0,
                'totalBudgetWan' => round($totalBudgetYuan / 10000.0, 2),
                'avgOverallProgress' => $totalProjects > 0 ? round($progressSum / $totalProjects, 1) : 0.0,
                'overdueProjectCount' => $overdueProjectCount,
                'reportOverdueCount' => $reportOverdueCount,
                'atRiskOrDelayedCount' => $atRiskOrDelayedCount,
                'overdueTaskCount' => $overdueTaskCount,
            ],
            'distributions' => [
                'byStage' => array_map(static fn (array $s): array => [
                    'key' => $s['key'],
                    'label' => $s['label'],
                    'count' => $s['count'],
                    'budgetWan' => round($s['budgetYuan'] / 10000.0, 2),
                ], array_values($stageBuckets)),
                'byFundingSource' => array_map(static fn (array $f): array => [
                    'key' => $f['key'],
                    'label' => $f['label'],
                    'count' => $f['count'],
                    'budgetWan' => round($f['budgetYuan'] / 10000.0, 2),
                ], array_values($fundingBuckets)),
                'byNature' => array_map(static fn (array $n): array => [
                    'key' => $n['key'],
                    'label' => $n['label'],
                    'count' => $n['count'],
                    'budgetWan' => round($n['budgetYuan'] / 10000.0, 2),
                ], array_values($natureBuckets)),
                'byReportStatus' => array_values($reportStatusCounts),
                'byProjectType' => array_slice($byProjectType, 0, 8),
            ],
            'taskSummary' => $taskSummary,
            'overdueProjects' => array_slice($overdueProjects, 0, 8),
            'trends' => [],
            'organizations' => array_slice($organizations, 0, 20),
            'alerts' => $alerts,
            'featured' => $featured,
        ];
    }
}
