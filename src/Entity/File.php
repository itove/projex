<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\FileRepository;
use App\Service\Lifecycle\LifecycleStageAttachmentCatalog;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\HttpFoundation\File\File as SymfonyFile;
use Symfony\Component\Validator\Constraints as Assert;
use Vich\UploaderBundle\Mapping\Attribute as Vich;

#[ORM\Entity(repositoryClass: FileRepository::class)]
#[ORM\Table(name: 'file')]
#[ORM\Index(columns: ['created_at'], name: 'idx_file_created_at')]
#[ORM\Index(columns: ['mime_type'], name: 'idx_file_mime_type')]
#[ORM\Index(columns: ['preliminary_decision_id'], name: 'idx_file_preliminary_decision')]
#[ORM\Index(columns: ['project_approval_id'], name: 'idx_file_project_approval')]
#[ORM\Index(columns: ['planning_design_id'], name: 'idx_file_planning_design')]
#[ORM\Index(columns: ['construction_preparation_id'], name: 'idx_file_construction_preparation')]
#[ORM\Index(columns: ['construction_implementation_id'], name: 'idx_file_construction_implementation')]
#[ORM\Index(columns: ['completion_acceptance_id'], name: 'idx_file_completion_acceptance')]
#[ORM\Index(columns: ['settlement_accounts_id'], name: 'idx_file_settlement_accounts')]
#[ORM\Index(columns: ['performance_evaluation_id'], name: 'idx_file_performance_evaluation')]
#[ORM\Index(columns: ['settlement_audit_id'], name: 'idx_file_settlement_audit')]
#[ORM\Index(columns: ['settlement_review_id'], name: 'idx_file_settlement_review')]
#[ORM\HasLifecycleCallbacks]
#[Vich\Uploadable]
class File
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: PreliminaryDecision::class, inversedBy: 'files')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?PreliminaryDecision $preliminaryDecision = null;

    #[ORM\ManyToOne(targetEntity: ProjectApproval::class, inversedBy: 'files')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?ProjectApproval $projectApproval = null;

    #[ORM\ManyToOne(targetEntity: PlanningDesign::class, inversedBy: 'files')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?PlanningDesign $planningDesign = null;

    #[ORM\ManyToOne(targetEntity: ConstructionPreparation::class, inversedBy: 'files')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?ConstructionPreparation $constructionPreparation = null;

    #[ORM\ManyToOne(targetEntity: ConstructionImplementation::class, inversedBy: 'files')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?ConstructionImplementation $constructionImplementation = null;

    #[ORM\ManyToOne(targetEntity: CompletionAcceptance::class, inversedBy: 'files')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?CompletionAcceptance $completionAcceptance = null;

    #[ORM\ManyToOne(targetEntity: SettlementAccounts::class, inversedBy: 'files')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?SettlementAccounts $settlementAccounts = null;

    #[ORM\ManyToOne(targetEntity: PerformanceEvaluation::class, inversedBy: 'files')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?PerformanceEvaluation $performanceEvaluation = null;

    #[ORM\ManyToOne(targetEntity: SettlementAudit::class, inversedBy: 'files')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?SettlementAudit $settlementAudit = null;

    #[ORM\ManyToOne(targetEntity: SettlementReview::class, inversedBy: 'files')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?SettlementReview $settlementReview = null;

    #[Vich\UploadableField(mapping: 'project_files', fileNameProperty: 'fileName', size: 'fileSize', mimeType: 'mimeType', originalName: 'originalName')]
    private ?SymfonyFile $file = null;

    #[ORM\Column(type: Types::STRING, length: 255)]
    private ?string $fileName = null;

    #[ORM\Column(type: Types::STRING, length: 255)]
    private ?string $originalName = null;

    #[ORM\Column(type: Types::STRING, length: 100, nullable: true)]
    private ?string $mimeType = null;

    #[ORM\Column(type: Types::INTEGER, nullable: true)]
    #[Assert\Positive]
    private ?int $fileSize = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(type: Types::STRING, length: 50, nullable: true)]
    private ?string $category = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function __toString(): string
    {
        return $this->originalName ?? $this->fileName ?? 'File #' . $this->id;
    }

    public function getFileSizeFormatted(): string
    {
        if ($this->fileSize === null) {
            return 'Unknown';
        }

        $units = ['B', 'KB', 'MB', 'GB'];
        $size = $this->fileSize;
        $unitIndex = 0;

        while ($size >= 1024 && $unitIndex < count($units) - 1) {
            $size /= 1024;
            $unitIndex++;
        }

        return round($size, 2) . ' ' . $units[$unitIndex];
    }

    // Getters and Setters
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFile(): ?SymfonyFile
    {
        return $this->file;
    }

    public function setFile(?SymfonyFile $file): self
    {
        $this->file = $file;

        if ($file) {
            $this->updatedAt = new \DateTimeImmutable();
        }

        return $this;
    }

    public function getFileName(): ?string
    {
        return $this->fileName;
    }

    public function setFileName(?string $fileName): self
    {
        $this->fileName = $fileName;
        return $this;
    }

    public function getOriginalName(): ?string
    {
        return $this->originalName;
    }

    public function setOriginalName(?string $originalName): self
    {
        $this->originalName = $originalName;
        return $this;
    }

    public function getMimeType(): ?string
    {
        return $this->mimeType;
    }

    public function setMimeType(?string $mimeType): self
    {
        $this->mimeType = $mimeType;
        return $this;
    }

    public function getFileSize(): ?int
    {
        return $this->fileSize;
    }

    public function setFileSize(?int $fileSize): self
    {
        $this->fileSize = $fileSize;
        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;
        return $this;
    }

    public function getCategory(): ?string
    {
        return $this->category;
    }

    public function setCategory(?string $category): self
    {
        $this->category = $category;
        return $this;
    }

    public function getCategoryLabel(): ?string
    {
        if ($this->category === null || $this->category === '') {
            return null;
        }

        return LifecycleStageAttachmentCatalog::labelForKey($this->category) ?? $this->category;
    }

    public function getPreliminaryDecision(): ?PreliminaryDecision
    {
        return $this->preliminaryDecision;
    }

    public function setPreliminaryDecision(?PreliminaryDecision $preliminaryDecision): self
    {
        $this->preliminaryDecision = $preliminaryDecision;
        return $this;
    }

    public function getProjectApproval(): ?ProjectApproval
    {
        return $this->projectApproval;
    }

    public function setProjectApproval(?ProjectApproval $projectApproval): self
    {
        $this->projectApproval = $projectApproval;
        return $this;
    }

    public function getPlanningDesign(): ?PlanningDesign
    {
        return $this->planningDesign;
    }

    public function setPlanningDesign(?PlanningDesign $planningDesign): self
    {
        $this->planningDesign = $planningDesign;
        return $this;
    }

    public function getConstructionPreparation(): ?ConstructionPreparation
    {
        return $this->constructionPreparation;
    }

    public function setConstructionPreparation(?ConstructionPreparation $constructionPreparation): self
    {
        $this->constructionPreparation = $constructionPreparation;
        return $this;
    }

    public function getConstructionImplementation(): ?ConstructionImplementation
    {
        return $this->constructionImplementation;
    }

    public function setConstructionImplementation(?ConstructionImplementation $constructionImplementation): self
    {
        $this->constructionImplementation = $constructionImplementation;
        return $this;
    }

    public function getCompletionAcceptance(): ?CompletionAcceptance
    {
        return $this->completionAcceptance;
    }

    public function setCompletionAcceptance(?CompletionAcceptance $completionAcceptance): self
    {
        $this->completionAcceptance = $completionAcceptance;
        return $this;
    }

    public function getSettlementAccounts(): ?SettlementAccounts
    {
        return $this->settlementAccounts;
    }

    public function setSettlementAccounts(?SettlementAccounts $settlementAccounts): self
    {
        $this->settlementAccounts = $settlementAccounts;
        return $this;
    }

    public function getPerformanceEvaluation(): ?PerformanceEvaluation
    {
        return $this->performanceEvaluation;
    }

    public function setPerformanceEvaluation(?PerformanceEvaluation $performanceEvaluation): self
    {
        $this->performanceEvaluation = $performanceEvaluation;
        return $this;
    }

    public function getSettlementAudit(): ?SettlementAudit
    {
        return $this->settlementAudit;
    }

    public function setSettlementAudit(?SettlementAudit $settlementAudit): self
    {
        $this->settlementAudit = $settlementAudit;
        return $this;
    }

    public function getSettlementReview(): ?SettlementReview
    {
        return $this->settlementReview;
    }

    public function setSettlementReview(?SettlementReview $settlementReview): self
    {
        $this->settlementReview = $settlementReview;
        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }
}
