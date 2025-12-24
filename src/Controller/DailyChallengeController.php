<?php
// src/Controller/DailyChallengeController.php

namespace App\Controller;

use App\Entity\DailyChallenge;
use App\Entity\User;
use App\Repository\DailyChallengeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/daily-challenge', name: 'api_daily_challenge_')]
class DailyChallengeController extends AbstractController
{
#[Route('/today', name: 'today', methods: ['GET'])]
#[IsGranted('ROLE_USER')]
public function getTodaysChallenge(
DailyChallengeRepository $challengeRepository
): JsonResponse {
$user = $this->getUser();
$challenge = $challengeRepository->createOrGetTodaysChallenge($user);

return $this->json([
'success' => true,
'data' => $challenge->toArray()
]);
}

#[Route('/complete-goal/{goalId}', name: 'complete_goal', methods: ['POST'])]
#[IsGranted('ROLE_USER')]
public function completeGoal(
string $goalId,
DailyChallengeRepository $challengeRepository,
EntityManagerInterface $entityManager
): JsonResponse {
$user = $this->getUser();
$challenge = $challengeRepository->findTodaysChallenge($user);

if (!$challenge) {
return $this->json([
'success' => false,
'message' => 'Challenge du jour non trouvé'
], 404);
}

// Vérifier si l'objectif existe
$goal = $challenge->getGoalById($goalId);
if (!$goal) {
return $this->json([
'success' => false,
'message' => 'Objectif non trouvé'
], 404);
}

$challenge->completeGoal($goalId);
$entityManager->flush();

return $this->json([
'success' => true,
'data' => [
'challenge' => $challenge->toArray(),
'all_goals_completed' => $challenge->isAllGoalsCompleted()
]
]);
}

#[Route('/uncomplete-goal/{goalId}', name: 'uncomplete_goal', methods: ['POST'])]
#[IsGranted('ROLE_USER')]
public function uncompleteGoal(
string $goalId,
DailyChallengeRepository $challengeRepository,
EntityManagerInterface $entityManager
): JsonResponse {
$user = $this->getUser();
$challenge = $challengeRepository->findTodaysChallenge($user);

if (!$challenge) {
return $this->json(['success' => false, 'message' => 'Challenge du jour non trouvé'], 404);
}

$challenge->uncompleteGoal($goalId);
$entityManager->flush();

return $this->json([
'success' => true,
'data' => $challenge->toArray()
]);
}

#[Route('/claim-reward', name: 'claim_reward', methods: ['POST'])]
#[IsGranted('ROLE_USER')]
public function claimReward(
DailyChallengeRepository $challengeRepository,
EntityManagerInterface $entityManager
): JsonResponse {
$user = $this->getUser();
$challenge = $challengeRepository->findTodaysChallenge($user);

if (!$challenge) {
return $this->json(['success' => false, 'message' => 'Challenge du jour non trouvé'], 404);
}

if ($challenge->isRewardClaimed()) {
return $this->json([
'success' => false,
'message' => 'Récompense déjà réclamée aujourd\'hui'
]);
}

if (!$challenge->isAllGoalsCompleted()) {
return $this->json([
'success' => false,
'message' => 'Complétez tous les objectifs pour réclamer votre récompense'
]);
}

// Calculer le bonus de série
$streak = $challengeRepository->getCurrentStreak($user);
$streakBonus = $this->calculateStreakBonus($streak);

$challenge->setStreakBonus($streakBonus);
$challenge->setRewardClaimed(true);
$challenge->setCurrentStreak($streak + 1);

// Ajouter les points à l'utilisateur
$totalPoints = $challenge->getTotalPointsWithBonus();
$user->addPoints($totalPoints);

$entityManager->flush();

return $this->json([
'success' => true,
'data' => [
'challenge' => $challenge->toArray(),
'points_earned' => $totalPoints,
'streak_bonus' => $streakBonus,
'new_streak' => $streak + 1,
'user_total_points' => $user->getTotalPoints()
]
]);
}

#[Route('/stats', name: 'stats', methods: ['GET'])]
#[IsGranted('ROLE_USER')]
public function getStats(
DailyChallengeRepository $challengeRepository
): JsonResponse {
$user = $this->getUser();

$today = new \DateTimeImmutable();
$monthStart = new \DateTimeImmutable('first day of this month');

$currentStreak = $challengeRepository->getCurrentStreak($user);
$totalPoints = $challengeRepository->getTotalPoints($user);
$monthlyStats = $challengeRepository->getMonthlyStats($user, $today);

return $this->json([
'success' => true,
'data' => [
'current_streak' => $currentStreak,
'total_points' => $totalPoints,
'monthly_stats' => $monthlyStats,
'todays_challenge_completed' => $challengeRepository->findTodaysChallenge($user)?->isRewardClaimed() ?? false
]
]);
}

#[Route('/history', name: 'history', methods: ['GET'])]
#[IsGranted('ROLE_USER')]
public function getHistory(
Request $request,
DailyChallengeRepository $challengeRepository
): JsonResponse {
$user = $this->getUser();

$limit = $request->query->get('limit', 30);
$offset = $request->query->get('offset', 0);

$today = new \DateTimeImmutable();
$startDate = $today->modify('-' . ($limit + $offset) . ' days');

$challenges = $challengeRepository->findChallengesByDateRange($user, $startDate, $today);

// Pagination
$paginatedChallenges = array_slice($challenges, $offset, $limit);

return $this->json([
'success' => true,
'data' => [
'challenges' => array_map(function($challenge) {
return $challenge->toArray();
}, $paginatedChallenges),
'pagination' => [
'total' => count($challenges),
'limit' => $limit,
'offset' => $offset,
'has_more' => count($challenges) > ($offset + $limit)
]
]
]);
}

#[Route('/reset', name: 'reset', methods: ['POST'])]
#[IsGranted('ROLE_USER')]
public function resetTodaysChallenge(
DailyChallengeRepository $challengeRepository,
EntityManagerInterface $entityManager
): JsonResponse {
$user = $this->getUser();
$challenge = $challengeRepository->findTodaysChallenge($user);

if (!$challenge) {
return $this->json(['success' => false, 'message' => 'Challenge du jour non trouvé'], 404);
}

// Réinitialiser les objectifs complétés
$challenge->setCompletedGoals([]);
$challenge->setRewardClaimed(false);
$challenge->setRewardClaimedAt(null);
$challenge->setEarnedPoints(0);
$challenge->setStreakBonus(0);

$entityManager->flush();

return $this->json([
'success' => true,
'message' => 'Challenge du jour réinitialisé',
'data' => $challenge->toArray()
]);
}

#[Route('/regenerate-goals', name: 'regenerate_goals', methods: ['POST'])]
#[IsGranted('ROLE_USER')]
public function regenerateGoals(
DailyChallengeRepository $challengeRepository,
EntityManagerInterface $entityManager
): JsonResponse {
$user = $this->getUser();
$challenge = $challengeRepository->findTodaysChallenge($user);

if (!$challenge) {
$challenge = $challengeRepository->createOrGetTodaysChallenge($user);
}

// Vérifier si des objectifs sont déjà complétés
if ($challenge->getCompletedGoalsCount() > 0) {
return $this->json([
'success' => false,
'message' => 'Impossible de regénérer les objectifs, certains sont déjà complétés'
]);
}

// Regénérer les objectifs
$newGoals = $challengeRepository->generateDailyGoals($user);
$challenge->setGoals($newGoals);

$entityManager->flush();

return $this->json([
'success' => true,
'message' => 'Objectifs regénérés avec succès',
'data' => $challenge->toArray()
]);
}

private function calculateStreakBonus(int $streak): int
{
if ($streak >= 30) return 50;    // 1 mois
if ($streak >= 14) return 30;    // 2 semaines
if ($streak >= 7)  return 20;    // 1 semaine
if ($streak >= 3)  return 10;    // 3 jours
return 0;                        // Pas de bonus
}
}