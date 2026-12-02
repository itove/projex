<?php

declare(strict_types=1);

namespace App\Tests\Service\Lifecycle;

use App\Entity\ConstructionImplementation;
use App\Entity\PreliminaryDecision;
use App\Entity\Project;
use App\Enum\ProjectLifecycleStage;
use App\Service\Lifecycle\ProjectLifecycleStageRegistry;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\TestCase;

class ProjectLifecycleStageRegistryTest extends TestCase
{
    private ProjectLifecycleStageRegistry $registry;

    protected function setUp(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $this->registry = new ProjectLifecycleStageRegistry($entityManager);
    }

    public function testStagesAreOrderedFromPreliminaryToSettlementReview(): void
    {
        $keys = array_map(static fn ($stage) => $stage->key, $this->registry->all());

        $this->assertSame([
            'preliminary',
            'approval',
            'planning',
            'preparation',
            'implementation',
            'acceptance',
            'settlement',
            'performance_evaluation',
            'settlement_audit',
            'settlement_review',
        ], $keys);
    }

    public function testCountMatchesNumberOfDefinitions(): void
    {
        $this->assertSame(10, $this->registry->count());
        $this->assertCount($this->registry->count(), $this->registry->all());
    }

    public function testFindReturnsMatchingDefinition(): void
    {
        $stage = $this->registry->find('implementation');

        $this->assertNotNull($stage);
        $this->assertSame('施工实施流程', $stage->name);
        $this->assertSame(ConstructionImplementation::class, $stage->entityClass);
        $this->assertSame('admin_construction_implementation', $stage->route);
    }

    public function testFindReturnsNullForUnknownKey(): void
    {
        $this->assertNull($this->registry->find('does_not_exist'));
    }

    public function testIndexOfReturnsZeroBasedPosition(): void
    {
        $this->assertSame(0, $this->registry->indexOf('preliminary'));
        $this->assertSame(6, $this->registry->indexOf('settlement'));
        $this->assertSame(7, $this->registry->indexOf('performance_evaluation'));
        $this->assertSame(8, $this->registry->indexOf('settlement_audit'));
        $this->assertSame(9, $this->registry->indexOf('settlement_review'));
        $this->assertNull($this->registry->indexOf('does_not_exist'));
    }

    public function testPreviousReturnsThePrecedingDefinition(): void
    {
        $preliminary = $this->registry->find('preliminary');
        $approval = $this->registry->find('approval');
        $settlement = $this->registry->find('settlement');
        $performanceEvaluation = $this->registry->find('performance_evaluation');
        $settlementAudit = $this->registry->find('settlement_audit');
        $settlementReview = $this->registry->find('settlement_review');

        $this->assertNotNull($preliminary);
        $this->assertNotNull($approval);
        $this->assertNotNull($settlement);
        $this->assertNotNull($performanceEvaluation);
        $this->assertNotNull($settlementAudit);
        $this->assertNotNull($settlementReview);
        $this->assertNull($this->registry->previous($preliminary));
        $this->assertSame('preliminary', $this->registry->previous($approval)?->key);
        $this->assertSame('acceptance', $this->registry->previous($settlement)?->key);
        $this->assertSame('settlement', $this->registry->previous($performanceEvaluation)?->key);
        $this->assertSame('performance_evaluation', $this->registry->previous($settlementAudit)?->key);
        $this->assertSame('settlement_audit', $this->registry->previous($settlementReview)?->key);
    }

    public function testUnpersistedProjectHasNoStageEntitiesWithoutQuerying(): void
    {
        $project = new Project();

        foreach ($this->registry->all() as $stage) {
            $this->assertNull($this->registry->getEntity($project, $stage));
            $this->assertNull($this->registry->findEntity($project, $stage->key));
            $this->assertNull($stage->getInfo(null));
        }
    }

    public function testGetEntityLooksUpStageRepositoryByProjectForPersistedProjects(): void
    {
        $project = $this->persistedProject(42);
        $expected = new ConstructionImplementation();

        $repository = $this->createMock(EntityRepository::class);
        $repository->expects($this->once())
            ->method('findOneBy')
            ->with(['project' => $project])
            ->willReturn($expected);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getRepository')
            ->with(ConstructionImplementation::class)
            ->willReturn($repository);

        $registry = new ProjectLifecycleStageRegistry($entityManager);

        $this->assertSame($expected, $registry->findEntity($project, 'implementation'));
    }

    public function testStageEnumForEntityClassMapsStageEntities(): void
    {
        $definition = $this->registry->findByEntityClass(PreliminaryDecision::class);

        $this->assertNotNull($definition);
        $this->assertSame('preliminary', $definition->key);
        $this->assertSame(ProjectLifecycleStage::Preliminary, $this->registry->stageEnumForEntityClass(PreliminaryDecision::class));
        $this->assertNull($this->registry->stageEnumForEntityClass(\App\Entity\Project::class));
    }

    public function testEachDefinitionHasRequiredAttachments(): void
    {
        foreach ($this->registry->all() as $definition) {
            $this->assertNotEmpty(
                $definition->requiredAttachments,
                sprintf('Stage %s should define requiredAttachments', $definition->key)
            );
        }
    }

    private function persistedProject(int $id): Project
    {
        $project = new Project();
        $reflection = new \ReflectionProperty(Project::class, 'id');
        $reflection->setValue($project, $id);

        return $project;
    }
}
