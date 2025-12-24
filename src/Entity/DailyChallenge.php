<?php
// src/Entity/DailyChallenge.php

namespace App\Entity;

use App\Repository\DailyChallengeRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DailyChallengeRepository::class)]
#[ORM\Table(name: 'daily_challenges')]
#[ORM\HasLifecycleCallbacks]
#[ORM\UniqueConstraint(name: 'user_date_unique', columns: ['user_id', 'challenge_date'])]
class DailyChallenge
{
#[ORM\Id]
#[ORM\GeneratedValue]
#[ORM\Column]
private ?int $id = null;

#[ORM\ManyToOne(targetEntity: User::class)]
#[ORM\JoinColumn(nullable: false)]
private ?User $user = null;

#[ORM\Column(type: 'date_immutable')]
private ?\DateTimeImmutable $challengeDate = null;

#[ORM\Column(type: 'json')]
private array $goals = [];

#[ORM\Column(type: 'json')]
private array $completedGoals = [];

#[ORM\Column]
private int $totalPoints = 0;

#[ORM\Column]
private int $earnedPoints = 0;

#[ORM\Column]
private int $streakBonus = 0;

#[ORM\Column]
private bool $rewardClaimed = false;

#[ORM\Column(type: 'datetime_immutable', nullable: true)]
private ?\DateTimeImmutable $rewardClaimedAt = null;

#[ORM\Column(type: 'datetime_immutable')]
private ?\DateTimeImmutable $createdAt = null;

#[ORM\Column(type: 'datetime_immutable', nullable: true)]
private ?\DateTimeImmutable $updatedAt = null;

#[ORM\Column]
private int $currentStreak = 0;

#[ORM\Column(nullable: true)]
private ?int $totalGoals = null;

#[ORM\Column(nullable: true)]
private ?int $completedGoalsCount = null;

public function __construct()
{
$this->createdAt = new \DateTimeImmutable();
$this->updatedAt = new \DateTimeImmutable();
$this->goals = [];
$this->completedGoals = [];
$this->totalPoints = 0;
$this->earnedPoints = 0;
$this->streakBonus = 0;
$this->rewardClaimed = false;
$this->currentStreak = 0;
}

public function getId(): ?int
{
return $this->id;
}

public function getUser(): ?User
{
return $this->user;
}

public function setUser(?User $user): static
{
$this->user = $user;
return $this;
}

public function getChallengeDate(): ?\DateTimeImmutable
{
return $this->challengeDate;
}

public function setChallengeDate(\DateTimeImmutable $challengeDate): static
{
$this->challengeDate = $challengeDate;
return $this;
}

public function getGoals(): array
{
return $this->goals;
}

public function setGoals(array $goals): static
{
$this->goals = $goals;
$this->totalGoals = count($goals);
$this->calculateTotalPoints();
return $this;
}

public function addGoal(array $goal): static
{
$this->goals[] = $goal;
$this->totalGoals = count($this->goals);
$this->calculateTotalPoints();
return $this;
}

public function getCompletedGoals(): array
{
return $this->completedGoals;
}

public function setCompletedGoals(array $completedGoals): static
{
$this->completedGoals = $completedGoals;
$this->completedGoalsCount = count($completedGoals);
$this->calculateEarnedPoints();
return $this;
}

public function completeGoal(string $goalId): static
{
if (!in_array($goalId, $this->completedGoals)) {
$this->completedGoals[] = $goalId;
$this->completedGoalsCount = count($this->completedGoals);
$this->calculateEarnedPoints();
$this->updatedAt = new \DateTimeImmutable();
}
return $this;
}

public function uncompleteGoal(string $goalId): static
{
$index = array_search($goalId, $this->completedGoals);
if ($index !== false) {
unset($this->completedGoals[$index]);
$this->completedGoals = array_values($this->completedGoals);
$this->completedGoalsCount = count($this->completedGoals);
$this->calculateEarnedPoints();
$this->updatedAt = new \DateTimeImmutable();
}
return $this;
}

public function isGoalCompleted(string $goalId): bool
{
return in_array($goalId, $this->completedGoals);
}

public function getTotalPoints(): int
{
return $this->totalPoints;
}

public function getEarnedPoints(): int
{
return $this->earnedPoints;
}

public function getStreakBonus(): int
{
return $this->streakBonus;
}

public function setStreakBonus(int $streakBonus): static
{
$this->streakBonus = $streakBonus;
return $this;
}

public function isRewardClaimed(): bool
{
return $this->rewardClaimed;
}

public function setRewardClaimed(bool $rewardClaimed): static
{
$this->rewardClaimed = $rewardClaimed;
if ($rewardClaimed && !$this->rewardClaimedAt) {
$this->rewardClaimedAt = new \DateTimeImmutable();
}
return $this;
}

public function getRewardClaimedAt(): ?\DateTimeImmutable
{
return $this->rewardClaimedAt;
}

public function getCreatedAt(): ?\DateTimeImmutable
{
return $this->createdAt;
}

public function getUpdatedAt(): ?\DateTimeImmutable
{
return $this->updatedAt;
}

public function getCurrentStreak(): int
{
return $this->currentStreak;
}

public function setCurrentStreak(int $currentStreak): static
{
$this->currentStreak = $currentStreak;
return $this;
}

public function getTotalGoals(): ?int
{
return $this->totalGoals;
}

public function getCompletedGoalsCount(): ?int
{
return $this->completedGoalsCount;
}

public function getProgressPercentage(): float
{
if ($this->totalGoals === 0) {
return 0;
}
return ($this->completedGoalsCount / $this->totalGoals) * 100;
}

public function isAllGoalsCompleted(): bool
{
return $this->totalGoals > 0 && $this->completedGoalsCount === $this->totalGoals;
}

public function getTotalPointsWithBonus(): int
{
return $this->earnedPoints + $this->streakBonus;
}

public function calculateTotalPoints(): void
{
$this->totalPoints = array_sum(array_column($this->goals, 'points'));
}

public function calculateEarnedPoints(): void
{
$this->earnedPoints = 0;
foreach ($this->goals as $goal) {
if (in_array($goal['id'], $this->completedGoals)) {
$this->earnedPoints += $goal['points'];
}
}
}

public function getGoalById(string $goalId): ?array
{
foreach ($this->goals as $goal) {
if ($goal['id'] === $goalId) {
return $goal;
}
}
return null;
}

public function toArray(): array
{
return [
'id' => $this->id,
'challenge_date' => $this->challengeDate->format('Y-m-d'),
'goals' => $this->goals,
'completed_goals' => $this->completedGoals,
'total_points' => $this->totalPoints,
'earned_points' => $this->earnedPoints,
'streak_bonus' => $this->streakBonus,
'reward_claimed' => $this->rewardClaimed,
'reward_claimed_at' => $this->rewardClaimedAt?->format('Y-m-d H:i:s'),
'current_streak' => $this->currentStreak,
'total_goals' => $this->totalGoals,
'completed_goals_count' => $this->completedGoalsCount,
'progress_percentage' => $this->getProgressPercentage(),
'all_goals_completed' => $this->isAllGoalsCompleted(),
'total_points_with_bonus' => $this->getTotalPointsWithBonus()
];
}

#[ORM\PrePersist]
#[ORM\PreUpdate]
public function updateTimestamps(): void
{
$this->updatedAt = new \DateTimeImmutable();
}

#[ORM\PrePersist]
public function setCreatedAtValue(): void
{
if ($this->createdAt === null) {
$this->createdAt = new \DateTimeImmutable();
}
}
}