<?php

namespace App\Entity;

use App\Repository\UserProgressRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: UserProgressRepository::class)]
#[ORM\Table(name: 'user_progress')]
#[ORM\UniqueConstraint(name: 'user_language_level_unique', columns: ['user_id', 'language', 'level'])]
#[ORM\HasLifecycleCallbacks] // AJOUTER CETTE LIGNE
class UserProgress
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    #[ORM\Column(length: 255)]
    private ?string $language = null;

    #[ORM\Column(length: 50)]
    private ?string $level = null;

    #[ORM\Column]
    private bool $isUnlocked = false;

    #[ORM\Column(nullable: true)]
    private ?float $quizScore = null;
    #[ORM\Column(nullable: true)]
    private ?bool $quizPassed = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $quizCompletedAt = null;

    #[ORM\Column(nullable: true)]
    private ?int $quizCorrectAnswers = null;

    #[ORM\Column(nullable: true)]
    private ?int $quizTotalQuestions = null;

    #[ORM\Column(nullable: true)]
    private ?int $quizTimeSpent = null;
    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $unlockedAt = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    // AJOUTER CE CHAMP
    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\Column(type: 'json')]
    private array $courseProgress = [];

    #[ORM\Column(type: 'integer', options: ['default' => 0])]
    private int $totalPoints = 0;

    #[ORM\Column(type: 'integer', options: ['default' => 0])]
    private int $completedLessons = 0;

    #[ORM\Column(type: 'float', options: ['default' => 0])]
    private float $progressPercentage = 0;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable(); // AJOUTER
        $this->isUnlocked = false;
        $this->totalPoints = 0;
        $this->completedLessons = 0;
        $this->progressPercentage = 0;
        $this->courseProgress = [];
    }

    public function getId(): ?int { return $this->id; }

    public function getUser(): ?User { return $this->user; }
    public function setUser(?User $user): static { $this->user = $user; return $this; }

    public function getLanguage(): ?string { return $this->language; }
    public function setLanguage(string $language): static { $this->language = $language; return $this; }

    public function getLevel(): ?string { return $this->level; }
    public function setLevel(string $level): static { $this->level = $level; return $this; }

    public function isUnlocked(): bool { return $this->isUnlocked; }
    public function setIsUnlocked(bool $isUnlocked): static {
        $this->isUnlocked = $isUnlocked;
        if ($isUnlocked && !$this->unlockedAt) {
            $this->unlockedAt = new \DateTimeImmutable();
        }
        return $this;
    }

    public function getQuizScore(): ?float { return $this->quizScore; }
    public function setQuizScore(?float $quizScore): static { $this->quizScore = $quizScore; return $this; }

    public function getUnlockedAt(): ?\DateTimeImmutable { return $this->unlockedAt; }

    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }

    // AJOUTER GETTER ET SETTER POUR UPDATEDAT
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }
    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): static {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    public function getCourseProgress(): array {
        return $this->courseProgress;
    }

    public function setCourseProgress(array $courseProgress): static {
        $this->courseProgress = $courseProgress;
        $this->calculateOverallProgress();
        $this->updatedAt = new \DateTimeImmutable(); // AJOUTER
        return $this;
    }

    public function updateCourseProgress(int $courseId, array $progressData): void
    {
        // Récupérer la progression actuelle
        $currentProgress = $this->getProgressForCourse($courseId);

        // Fusionner les données
        $updatedProgress = array_merge($currentProgress, $progressData);

        // S'assurer que les champs requis sont présents
        if (!isset($updatedProgress['started_at']) && ($updatedProgress['started'] ?? false)) {
            $updatedProgress['started_at'] = (new \DateTimeImmutable())->format('Y-m-d H:i:s');
        }

        // Mettre à jour la progression
        $this->courseProgress[$courseId] = $updatedProgress;
        $this->calculateOverallProgress();
        $this->updatedAt = new \DateTimeImmutable(); // AJOUTER
    }

    public function getProgressForCourse(int $courseId): array
    {
        $progress = $this->courseProgress[$courseId] ?? [];

        return array_merge([
            'started' => false,
            'started_at' => null,
            'current_section' => 0,
            'completed_sections' => [],
            'progress_percentage' => 0,
            'points_earned' => 0,
            'total_points' => 100,
            'last_accessed' => null,
            'pdf_opened' => false,
            'course_name' => '',
            'course_level' => ''
        ], $progress);
    }

    public function isCourseCompleted(int $courseId): bool
    {
        $courseProgress = $this->getProgressForCourse($courseId);
        return ($courseProgress['progress_percentage'] ?? 0) >= 100;
    }

    public function getCompletedCoursesCount(): int
    {
        $completed = 0;
        foreach (array_keys($this->courseProgress) as $courseId) {
            if ($this->isCourseCompleted($courseId)) {
                $completed++;
            }
        }
        return $completed;
    }

    public function calculateOverallProgress(): void
    {
        $totalCourses = count($this->courseProgress);
        if ($totalCourses === 0) {
            $this->progressPercentage = 0;
            $this->completedLessons = 0;
            $this->totalPoints = 0;
            return;
        }

        $completedCount = 0;
        $totalPoints = 0;

        foreach (array_keys($this->courseProgress) as $courseId) {
            $courseProgress = $this->getProgressForCourse($courseId);
            if (($courseProgress['progress_percentage'] ?? 0) >= 100) {
                $completedCount++;
            }
            $totalPoints += $courseProgress['points_earned'] ?? 0;
        }

        $this->completedLessons = $completedCount;
        $this->totalPoints = $totalPoints;
        $this->progressPercentage = ($completedCount / $totalCourses) * 100;
    }

    public function getTotalPoints(): int { return $this->totalPoints; }
    public function setTotalPoints(int $totalPoints): static {
        $this->totalPoints = $totalPoints;
        $this->updatedAt = new \DateTimeImmutable(); // AJOUTER
        return $this;
    }

    public function getCompletedLessons(): int { return $this->completedLessons; }
    public function setCompletedLessons(int $completedLessons): static {
        $this->completedLessons = $completedLessons;
        $this->updatedAt = new \DateTimeImmutable(); // AJOUTER
        return $this;
    }

    public function getProgressPercentage(): float { return $this->progressPercentage; }
    public function setProgressPercentage(float $progressPercentage): static {
        $this->progressPercentage = $progressPercentage;
        $this->updatedAt = new \DateTimeImmutable(); // AJOUTER
        return $this;
    }

    // AJOUTER CES MÉTHODES DE LIFECYCLE
    #[ORM\PrePersist]
    public function setCreatedAtValue(): void
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function setUpdatedAtValue(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }
    public function isQuizPassed(): ?bool
    {
        return $this->quizPassed;
    }

    public function setQuizPassed(?bool $quizPassed): static
    {
        $this->quizPassed = $quizPassed;
        if ($quizPassed) {
            $this->quizCompletedAt = new \DateTimeImmutable();
        }
        return $this;
    }

    public function getQuizCompletedAt(): ?\DateTimeImmutable
    {
        return $this->quizCompletedAt;
    }

    public function setQuizCompletedAt(?\DateTimeImmutable $quizCompletedAt): static
    {
        $this->quizCompletedAt = $quizCompletedAt;
        return $this;
    }

    public function getQuizCorrectAnswers(): ?int
    {
        return $this->quizCorrectAnswers;
    }

    public function setQuizCorrectAnswers(?int $quizCorrectAnswers): static
    {
        $this->quizCorrectAnswers = $quizCorrectAnswers;
        return $this;
    }

    public function getQuizTotalQuestions(): ?int
    {
        return $this->quizTotalQuestions;
    }

    public function setQuizTotalQuestions(?int $quizTotalQuestions): static
    {
        $this->quizTotalQuestions = $quizTotalQuestions;
        return $this;
    }

    public function getQuizTimeSpent(): ?int
    {
        return $this->quizTimeSpent;
    }

    public function setQuizTimeSpent(?int $quizTimeSpent): static
    {
        $this->quizTimeSpent = $quizTimeSpent;
        return $this;
    }
}