<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\SettlementAuditRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: SettlementAuditRepository::class)]
#[ORM\Table(name: 'settlement_audit')]
#[ORM\Index(columns: ['audit_date'], name: 'idx_settlement_audit_date')]
#[ORM\Index(columns: ['created_at'], name: 'idx_settlement_audit_created_at')]
#[ORM\HasLifecycleCallbacks]
class SettlementAudit implements LifecycleStageInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    #[ORM\OneToOne(targetEntity: Project::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull(message: '所属项目不能为空')]
    private ?Project $project = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $auditDate = null;

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    private ?string $auditUnit = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $auditConclusionDetails = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $auditAdjustmentDetails = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $auditFindingsDetails = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $rectificationDetails = null;

    #[ORM\OneToMany(targetEntity: File::class, mappedBy: 'settlementAudit', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $files;

    #[ORM\OneToMany(targetEntity: Image::class, mappedBy: 'settlementAudit', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $images;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->files = new ArrayCollection();
        $this->images = new ArrayCollection();
    }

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
        return $this->project !== null
            ? $this->project->getProjectName() . ' - 结算审计'
            : 'SettlementAudit #' . $this->id;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProject(): ?Project
    {
        return $this->project;
    }

    public function setProject(?Project $project): self
    {
        $this->project = $project;
        return $this;
    }

    public function getAuditDate(): ?\DateTimeImmutable
    {
        return $this->auditDate;
    }

    public function setAuditDate(?\DateTimeImmutable $auditDate): self
    {
        $this->auditDate = $auditDate;
        return $this;
    }

    public function isComplete(): bool
    {
        return $this->auditDate !== null;
    }

    public function getAuditUnit(): ?string
    {
        return $this->auditUnit;
    }

    public function setAuditUnit(?string $auditUnit): self
    {
        $this->auditUnit = $auditUnit;
        return $this;
    }

    public function getAuditConclusionDetails(): ?string
    {
        return $this->auditConclusionDetails;
    }

    public function setAuditConclusionDetails(?string $auditConclusionDetails): self
    {
        $this->auditConclusionDetails = $auditConclusionDetails;
        return $this;
    }

    public function getAuditAdjustmentDetails(): ?string
    {
        return $this->auditAdjustmentDetails;
    }

    public function setAuditAdjustmentDetails(?string $auditAdjustmentDetails): self
    {
        $this->auditAdjustmentDetails = $auditAdjustmentDetails;
        return $this;
    }

    public function getAuditFindingsDetails(): ?string
    {
        return $this->auditFindingsDetails;
    }

    public function setAuditFindingsDetails(?string $auditFindingsDetails): self
    {
        $this->auditFindingsDetails = $auditFindingsDetails;
        return $this;
    }

    public function getRectificationDetails(): ?string
    {
        return $this->rectificationDetails;
    }

    public function setRectificationDetails(?string $rectificationDetails): self
    {
        $this->rectificationDetails = $rectificationDetails;
        return $this;
    }

    /**
     * @return Collection<int, File>
     */
    public function getFiles(): Collection
    {
        return $this->files;
    }

    public function addFile(File $file): self
    {
        if (!$this->files->contains($file)) {
            $this->files->add($file);
            $file->setSettlementAudit($this);
        }

        return $this;
    }

    public function removeFile(File $file): self
    {
        if ($this->files->removeElement($file)) {
            if ($file->getSettlementAudit() === $this) {
                $file->setSettlementAudit(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Image>
     */
    public function getImages(): Collection
    {
        return $this->images;
    }

    public function addImage(Image $image): self
    {
        if (!$this->images->contains($image)) {
            $this->images->add($image);
            $image->setSettlementAudit($this);
        }

        return $this;
    }

    public function removeImage(Image $image): self
    {
        if ($this->images->removeElement($image)) {
            if ($image->getSettlementAudit() === $this) {
                $image->setSettlementAudit(null);
            }
        }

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
