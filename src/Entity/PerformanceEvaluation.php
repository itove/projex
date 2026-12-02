<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\PerformanceEvaluationRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: PerformanceEvaluationRepository::class)]
#[ORM\Table(name: 'performance_evaluation')]
#[ORM\Index(columns: ['evaluation_date'], name: 'idx_performance_evaluation_date')]
#[ORM\Index(columns: ['created_at'], name: 'idx_performance_evaluation_created_at')]
#[ORM\HasLifecycleCallbacks]
class PerformanceEvaluation implements LifecycleStageInterface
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
    private ?\DateTimeImmutable $evaluationDate = null;

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    private ?string $evaluationUnit = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $evaluationResultDetails = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $indicatorAchievementDetails = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $benefitAnalysisDetails = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $issuesAndSuggestionsDetails = null;

    #[ORM\OneToMany(targetEntity: File::class, mappedBy: 'performanceEvaluation', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $files;

    #[ORM\OneToMany(targetEntity: Image::class, mappedBy: 'performanceEvaluation', cascade: ['persist', 'remove'], orphanRemoval: true)]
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
            ? $this->project->getProjectName() . ' - 绩效评价'
            : 'PerformanceEvaluation #' . $this->id;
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

    public function getEvaluationDate(): ?\DateTimeImmutable
    {
        return $this->evaluationDate;
    }

    public function setEvaluationDate(?\DateTimeImmutable $evaluationDate): self
    {
        $this->evaluationDate = $evaluationDate;
        return $this;
    }

    public function isComplete(): bool
    {
        return $this->evaluationDate !== null;
    }

    public function getEvaluationUnit(): ?string
    {
        return $this->evaluationUnit;
    }

    public function setEvaluationUnit(?string $evaluationUnit): self
    {
        $this->evaluationUnit = $evaluationUnit;
        return $this;
    }

    public function getEvaluationResultDetails(): ?string
    {
        return $this->evaluationResultDetails;
    }

    public function setEvaluationResultDetails(?string $evaluationResultDetails): self
    {
        $this->evaluationResultDetails = $evaluationResultDetails;
        return $this;
    }

    public function getIndicatorAchievementDetails(): ?string
    {
        return $this->indicatorAchievementDetails;
    }

    public function setIndicatorAchievementDetails(?string $indicatorAchievementDetails): self
    {
        $this->indicatorAchievementDetails = $indicatorAchievementDetails;
        return $this;
    }

    public function getBenefitAnalysisDetails(): ?string
    {
        return $this->benefitAnalysisDetails;
    }

    public function setBenefitAnalysisDetails(?string $benefitAnalysisDetails): self
    {
        $this->benefitAnalysisDetails = $benefitAnalysisDetails;
        return $this;
    }

    public function getIssuesAndSuggestionsDetails(): ?string
    {
        return $this->issuesAndSuggestionsDetails;
    }

    public function setIssuesAndSuggestionsDetails(?string $issuesAndSuggestionsDetails): self
    {
        $this->issuesAndSuggestionsDetails = $issuesAndSuggestionsDetails;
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
            $file->setPerformanceEvaluation($this);
        }

        return $this;
    }

    public function removeFile(File $file): self
    {
        if ($this->files->removeElement($file)) {
            if ($file->getPerformanceEvaluation() === $this) {
                $file->setPerformanceEvaluation(null);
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
            $image->setPerformanceEvaluation($this);
        }

        return $this;
    }

    public function removeImage(Image $image): self
    {
        if ($this->images->removeElement($image)) {
            if ($image->getPerformanceEvaluation() === $this) {
                $image->setPerformanceEvaluation(null);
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
