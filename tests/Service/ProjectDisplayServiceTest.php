<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\File;
use App\Entity\CompletionAcceptance;
use App\Entity\ConstructionImplementation;
use App\Entity\ConstructionPreparation;
use App\Entity\PerformanceEvaluation;
use App\Entity\PlanningDesign;
use App\Entity\PreliminaryDecision;
use App\Entity\Project;
use App\Entity\ProjectApproval;
use App\Entity\SettlementAccounts;
use App\Entity\SettlementAudit;
use App\Entity\SettlementReview;
use App\Service\Lifecycle\LifecycleStageAttachmentCatalog;
use App\Service\Lifecycle\ProjectLifecycleStageRegistry;
use App\Service\Lifecycle\StageAttachmentComplianceService;
use App\Service\ProjectDisplayService;
use App\Service\ProjectProgressReportService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\TestCase;

class ProjectDisplayServiceTest extends TestCase
{
    /**
     * Stage entities keyed by entity class, consulted by the mocked
     * registry's EntityManager. Tests mutate this array in place to
     * simulate a project progressing through stages, since Project no
     * longer holds direct references to its stage entities.
     *
     * @var array<class-string, object>
     */
    private array $entitiesByClass;

    private Project $project;

    private ProjectDisplayService $displayService;

    private ProjectProgressReportService $progressReportService;

    protected function setUp(): void
    {
        $this->entitiesByClass = [];
        $this->project = $this->persistedProject(1);
        $this->progressReportService = $this->createMock(ProjectProgressReportService::class);
        $this->displayService = new ProjectDisplayService(
            $this->mockRegistry(),
            new StageAttachmentComplianceService(),
            $this->progressReportService,
        );
    }

    public function testFreshProjectHasNoActiveStage(): void
    {
        $this->assertSame('待前期决策', $this->displayService->getCurrentStageLabel($this->project));
        $this->assertSame(0, $this->displayService->getLifecycleStageNumber($this->project));
        $this->assertSame(0, $this->displayService->getOverallProgressPercentage($this->project));
    }

    public function testCurrentStageTracksTheFurthestStartedStage(): void
    {
        $this->entitiesByClass[PreliminaryDecision::class] = new PreliminaryDecision();

        $this->assertSame('前期决策中', $this->displayService->getCurrentStageLabel($this->project));
        $this->assertSame(1, $this->displayService->getLifecycleStageNumber($this->project));

        $this->entitiesByClass[ProjectApproval::class] = new ProjectApproval();

        $this->assertSame('立项中', $this->displayService->getCurrentStageLabel($this->project));
        $this->assertSame(2, $this->displayService->getLifecycleStageNumber($this->project));
    }

    public function testStageStatusReflectsIsCompleteRatherThanReflection(): void
    {
        $preliminary = new PreliminaryDecision();
        $this->entitiesByClass[PreliminaryDecision::class] = $preliminary;

        $stages = $this->displayService->getLifecycleStages($this->project);
        $this->assertSame('in_progress', $stages[0]['status']);

        $preliminary->setCompletionDate(new \DateTimeImmutable('2026-01-01'));

        $stages = $this->displayService->getLifecycleStages($this->project);
        $this->assertSame('completed', $stages[0]['status']);
        $this->assertSame('not_started', $stages[1]['status']);
    }

    public function testOnlyImplementationStageCarriesAProgressKey(): void
    {
        $this->entitiesByClass[PreliminaryDecision::class] = new PreliminaryDecision();
        $this->entitiesByClass[ConstructionImplementation::class] = (new ConstructionImplementation())->setCurrentProgress(42);

        $stages = $this->displayService->getLifecycleStages($this->project);

        $this->assertArrayNotHasKey('progress', $stages[0]);
        $this->assertArrayHasKey('progress', $stages[4]);
        $this->assertSame(42, $stages[4]['progress']);
    }

    public function testLifecycleStagesExposeRegistryRequirementsHint(): void
    {
        $stages = $this->displayService->getLifecycleStages($this->project);

        $this->assertSame('需上传项目建议书、可行性研究报告等文档', $stages[0]['requirementsHint']);
        $this->assertSame('需上传竣工结算书、决算报告、审计报告等', $stages[6]['requirementsHint']);
    }

    public function testLifecycleStagesExposeAttachmentChecklist(): void
    {
        $preliminary = new PreliminaryDecision();
        $preliminary->addFile((new File())->setCategory('project_proposal'));
        $this->entitiesByClass[PreliminaryDecision::class] = $preliminary;

        $stages = $this->displayService->getLifecycleStages($this->project);
        $attachments = $stages[0]['attachments'];

        $this->assertNotEmpty($attachments);
        $this->assertFalse($stages[0]['attachmentsCompliant']);
        $this->assertGreaterThan(0, $stages[0]['missingRequiredAttachments']);

        $proposal = null;
        foreach ($attachments as $item) {
            if ($item['key'] === 'project_proposal') {
                $proposal = $item;
                break;
            }
        }

        $this->assertNotNull($proposal);
        $this->assertTrue($proposal['satisfied']);
    }

    public function testCanStartNextStageOnlyAfterPreviousRequiredAttachmentsAreComplete(): void
    {
        $stages = $this->displayService->getLifecycleStages($this->project);
        $this->assertTrue($stages[0]['canStart']);
        $this->assertFalse($stages[1]['canStart']);

        $preliminary = new PreliminaryDecision();
        $this->entitiesByClass[PreliminaryDecision::class] = $preliminary;

        $stages = $this->displayService->getLifecycleStages($this->project);
        $this->assertFalse($stages[0]['attachmentsCompliant']);
        $this->assertFalse($stages[1]['canStart']);

        $this->attachRequiredFiles($preliminary, 'preliminary');

        $stages = $this->displayService->getLifecycleStages($this->project);
        $this->assertTrue($stages[0]['attachmentsCompliant']);
        $this->assertTrue($stages[1]['canStart']);
        $this->assertFalse($stages[2]['canStart']);

        $this->assertNull($this->displayService->previousStageStartBlockReason($this->project, ProjectApproval::class));

        $this->entitiesByClass[PreliminaryDecision::class] = new PreliminaryDecision();
        $reason = $this->displayService->previousStageStartBlockReason($this->project, ProjectApproval::class);
        $this->assertNotNull($reason);
        $this->assertStringContainsString('前期决策', $reason);
        $this->assertTrue($this->displayService->canStartStage($this->project, PreliminaryDecision::class));
        $this->assertFalse($this->displayService->canStartStage($this->project, ProjectApproval::class));
    }

    public function testOverallProgressAddsPartialCreditWhileImplementing(): void
    {
        $this->entitiesByClass[PreliminaryDecision::class] = new PreliminaryDecision();
        $this->entitiesByClass[ProjectApproval::class] = new ProjectApproval();
        $this->entitiesByClass[PlanningDesign::class] = new PlanningDesign();
        $this->entitiesByClass[ConstructionPreparation::class] = new ConstructionPreparation();
        $this->entitiesByClass[ConstructionImplementation::class] = (new ConstructionImplementation())->setCurrentProgress(50);

        // 5 of 10 stages reached (50%) plus half credit for the stage (5%) = 55%
        $this->assertSame(55, $this->displayService->getOverallProgressPercentage($this->project));
    }

    public function testOverallProgressReaches100WhenEveryStageStarted(): void
    {
        $this->entitiesByClass[PreliminaryDecision::class] = new PreliminaryDecision();
        $this->entitiesByClass[ProjectApproval::class] = new ProjectApproval();
        $this->entitiesByClass[PlanningDesign::class] = new PlanningDesign();
        $this->entitiesByClass[ConstructionPreparation::class] = new ConstructionPreparation();
        $this->entitiesByClass[ConstructionImplementation::class] = new ConstructionImplementation();
        $this->entitiesByClass[CompletionAcceptance::class] = new CompletionAcceptance();
        $this->entitiesByClass[SettlementAccounts::class] = new SettlementAccounts();
        $this->entitiesByClass[PerformanceEvaluation::class] = new PerformanceEvaluation();
        $this->entitiesByClass[SettlementAudit::class] = new SettlementAudit();
        $this->entitiesByClass[SettlementReview::class] = new SettlementReview();

        $this->assertSame(10, $this->displayService->getLifecycleStageNumber($this->project));
        $this->assertSame(100, $this->displayService->getOverallProgressPercentage($this->project));
    }

    public function testGetStageFileCountHandlesNullAndEmptyCollections(): void
    {
        $this->assertSame(0, $this->displayService->getStageFileCount(null));
        $this->assertSame(0, $this->displayService->getStageFileCount(new PreliminaryDecision()));
    }

    public function testIsProgressReportOverdueDelegatesToProgressReportService(): void
    {
        $this->progressReportService->expects($this->once())
            ->method('isReportOverdue')
            ->with($this->project)
            ->willReturn(true);

        $this->assertTrue($this->displayService->isProgressReportOverdue($this->project));
    }

    private function mockRegistry(): ProjectLifecycleStageRegistry
    {
        $project = $this->project;
        $entitiesByClass = &$this->entitiesByClass;

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getRepository')->willReturnCallback(
            function (string $class) use ($project, &$entitiesByClass): EntityRepository {
                $repository = $this->createMock(EntityRepository::class);
                $repository->method('findOneBy')->willReturnCallback(
                    static function (array $criteria) use ($class, $project, &$entitiesByClass) {
                        if (($criteria['project'] ?? null) !== $project) {
                            return null;
                        }

                        return $entitiesByClass[$class] ?? null;
                    }
                );

                return $repository;
            }
        );

        return new ProjectLifecycleStageRegistry($entityManager);
    }

    private function persistedProject(int $id): Project
    {
        $project = new Project();
        $reflection = new \ReflectionProperty(Project::class, 'id');
        $reflection->setValue($project, $id);

        return $project;
    }

    private function attachRequiredFiles(PreliminaryDecision $stage, string $stageKey): void
    {
        foreach (LifecycleStageAttachmentCatalog::forStage($stageKey) as $requirement) {
            if ($requirement->required) {
                $stage->addFile((new File())->setCategory($requirement->key));
            }
        }
    }
}
