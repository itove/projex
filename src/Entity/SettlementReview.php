<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\SettlementReviewRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: SettlementReviewRepository::class)]
#[ORM\Table(name: 'settlement_review')]
#[ORM\Index(columns: ['review_date'], name: 'idx_settlement_review_date')]
#[ORM\Index(columns: ['created_at'], name: 'idx_settlement_review_created_at')]
#[ORM\HasLifecycleCallbacks]
class SettlementReview implements LifecycleStageInterface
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
    private ?\DateTimeImmutable $reviewDate = null;

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    private ?string $reviewUnit = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $reviewConclusionDetails = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $reviewAdjustmentDetails = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $disputeHandlingDetails = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $finalConfirmationDetails = null;

    #[ORM\OneToMany(targetEntity: File::class, mappedBy: 'settlementReview', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $files;

    #[ORM\OneToMany(targetEntity: Image::class, mappedBy: 'settlementReview', cascade: ['persist', 'remove'], orphanRemoval: true)]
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
            ? $this->project->getProjectName() . ' - 结算复审'
            : 'SettlementReview #' . $this->id;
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

    public function getReviewDate(): ?\DateTimeImmutable
    {
        return $this->reviewDate;
    }

    public function setReviewDate(?\DateTimeImmutable $reviewDate): self
    {
        $this->reviewDate = $reviewDate;
        return $this;
    }

    public function isComplete(): bool
    {
        return $this->reviewDate !== null;
    }

    public function getReviewUnit(): ?string
    {
        return $this->reviewUnit;
    }

    public function setReviewUnit(?string $reviewUnit): self
    {
        $this->reviewUnit = $reviewUnit;
        return $this;
    }

    public function getReviewConclusionDetails(): ?string
    {
        return $this->reviewConclusionDetails;
    }

    public function setReviewConclusionDetails(?string $reviewConclusionDetails): self
    {
        $this->reviewConclusionDetails = $reviewConclusionDetails;
        return $this;
    }

    public function getReviewAdjustmentDetails(): ?string
    {
        return $this->reviewAdjustmentDetails;
    }

    public function setReviewAdjustmentDetails(?string $reviewAdjustmentDetails): self
    {
        $this->reviewAdjustmentDetails = $reviewAdjustmentDetails;
        return $this;
    }

    public function getDisputeHandlingDetails(): ?string
    {
        return $this->disputeHandlingDetails;
    }

    public function setDisputeHandlingDetails(?string $disputeHandlingDetails): self
    {
        $this->disputeHandlingDetails = $disputeHandlingDetails;
        return $this;
    }

    public function getFinalConfirmationDetails(): ?string
    {
        return $this->finalConfirmationDetails;
    }

    public function setFinalConfirmationDetails(?string $finalConfirmationDetails): self
    {
        $this->finalConfirmationDetails = $finalConfirmationDetails;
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
            $file->setSettlementReview($this);
        }

        return $this;
    }

    public function removeFile(File $file): self
    {
        if ($this->files->removeElement($file)) {
            if ($file->getSettlementReview() === $this) {
                $file->setSettlementReview(null);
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
            $image->setSettlementReview($this);
        }

        return $this;
    }

    public function removeImage(Image $image): self
    {
        if ($this->images->removeElement($image)) {
            if ($image->getSettlementReview() === $this) {
                $image->setSettlementReview(null);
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
