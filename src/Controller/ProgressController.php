<?php
// src/Controller/ProgressController.php

namespace App\Controller;

use App\Entity\DailyChallenge;
use App\Entity\UserProgress;
use App\Repository\DailyChallengeRepository;
use App\Repository\UserProgressRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/progress', name: 'app_progress_')]
class ProgressController extends AbstractController
{
#[Route('', name: 'index', methods: ['GET'])]
#[IsGranted('ROLE_USER')]
public function index(
DailyChallengeRepository $challengeRepository,
UserProgressRepository $userProgressRepository
): Response {
$user = $this->getUser();

// Récupérer la progression des langues
$languageProgress = $userProgressRepository->findBy(['user' => $user]);

// Récupérer les statistiques générales
$stats = $this->getCombinedStats($user, $challengeRepository, $userProgressRepository);

return $this->render('progress/index.html.twig', [
'current_month' => date('F Y'),
'stats' => $stats,
'language_progress' => $languageProgress,
'user' => $user
]);
}

#[Route('/stats', name: 'stats', methods: ['GET'])]
#[IsGranted('ROLE_USER')]
public function getStats(
DailyChallengeRepository $challengeRepository,
UserProgressRepository $userProgressRepository,
Request $request
): JsonResponse {
$user = $this->getUser();

// Récupérer la période demandée
$period = $request->query->get('period', 'month');
$dateParam = $request->query->get('date', date('Y-m'));

// Récupérer les données selon la période
$chartData = $this->getChartDataForPeriod($user, $period, $dateParam, $challengeRepository, $userProgressRepository);

// Récupérer les statistiques combinées
$combinedStats = $this->getCombinedStats($user, $challengeRepository, $userProgressRepository);

// Récupérer les récompenses récentes
$recentRewards = $this->getRecentRewards($user, $challengeRepository);

// Récupérer la progression par langue
$languageProgress = $this->getLanguageProgressData($user, $userProgressRepository);

return $this->json([
'success' => true,
'data' => [
'period' => $period,
'chart_data' => $chartData,
'stats' => $combinedStats,
'recent_rewards' => $recentRewards,
'language_progress' => $languageProgress,
'achievements' => $this->getAchievements($user, $challengeRepository, $userProgressRepository)
]
]);
}

#[Route('/rewards', name: 'rewards', methods: ['GET'])]
#[IsGranted('ROLE_USER')]
public function getRewards(
DailyChallengeRepository $challengeRepository,
UserProgressRepository $userProgressRepository,
Request $request
): JsonResponse {
$user = $this->getUser();

$limit = $request->query->get('limit', 50);
$page = $request->query->get('page', 1);
$offset = ($page - 1) * $limit;

// Récupérer les challenges avec récompenses
$qb = $challengeRepository->createQueryBuilder('dc')
->where('dc.user = :user')
->andWhere('dc.rewardClaimed = true')
->setParameter('user', $user)
->orderBy('dc.challengeDate', 'DESC')
->setFirstResult($offset)
->setMaxResults($limit);

$rewards = $qb->getQuery()->getResult();

// Récupérer les statistiques combinées
$combinedStats = $this->getCombinedStats($user, $challengeRepository, $userProgressRepository);

return $this->json([
'success' => true,
'data' => [
'rewards' => array_map(function($challenge) {
return [
'date' => $challenge->getChallengeDate()->format('Y-m-d'),
'points' => $challenge->getTotalPointsWithBonus(),
'earned_points' => $challenge->getEarnedPoints(),
'streak_bonus' => $challenge->getStreakBonus(),
'goals_completed' => $challenge->getCompletedGoalsCount(),
'total_goals' => $challenge->getTotalGoals(),
'streak' => $challenge->getCurrentStreak()
];
}, $rewards),
'stats' => $combinedStats,
'pagination' => [
'page' => $page,
'limit' => $limit,
'has_more' => count($rewards) === $limit
]
]
]);
}

#[Route('/language/{language}', name: 'language_details', methods: ['GET'])]
#[IsGranted('ROLE_USER')]
public function getLanguageProgress(
string $language,
UserProgressRepository $userProgressRepository,
DailyChallengeRepository $challengeRepository
): JsonResponse {
$user = $this->getUser();

// Récupérer la progression pour cette langue
$languageProgress = $userProgressRepository->findOneBy([
'user' => $user,
'language' => $language
]);

if (!$languageProgress) {
return $this->json([
'success' => false,
'message' => 'Aucune progression trouvée pour cette langue'
], 404);
}

// Récupérer les challenges liés à cette langue
$languageChallenges = $this->getChallengesForLanguage($user, $language, $challengeRepository);

// Statistiques spécifiques à la langue
$languageStats = [
'total_points' => $languageProgress->getTotalPoints(),
'progress_percentage' => $languageProgress->getProgressPercentage(),
'completed_lessons' => $languageProgress->getCompletedLessons(),
'quiz_score' => $languageProgress->getQuizScore(),
'quiz_passed' => $languageProgress->isQuizPassed(),
'unlocked' => $languageProgress->isUnlocked(),
'level' => $languageProgress->getLevel()
];

return $this->json([
'success' => true,
'data' => [
'language' => $language,
'progress' => $languageProgress->toArray(),
'stats' => $languageStats,
'challenges' => $languageChallenges,
'course_progress' => $languageProgress->getCourseProgress()
]
]);
}
// src/Controller/ProgressController.php

    #[Route('/monthly-progress', name: 'monthly_progress', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function getMonthlyProgress(
        UserProgressRepository $userProgressRepository,
        Request $request
    ): JsonResponse {
        $user = $this->getUser();

        // Paramètres de période
        $months = $request->query->get('months', 6); // Par défaut 6 derniers mois
        $language = $request->query->get('language', null); // Filtrer par langue si spécifiée

        // Calculer la date de début
        $endDate = new \DateTimeImmutable();
        $startDate = $endDate->modify("-$months months");

        // Récupérer les données de progression
        $progressData = $userProgressRepository->getMonthlyProgressData($user, $startDate, $endDate, $language);

        return $this->json([
            'success' => true,
            'data' => $progressData
        ]);
    }

private function getChartDataForPeriod($user, string $period, string $dateParam,
DailyChallengeRepository $challengeRepository, UserProgressRepository $userProgressRepository): array
{
switch ($period) {
case 'week':
$startDate = new \DateTimeImmutable($dateParam);
$endDate = $startDate->modify('+6 days');
$format = 'Y-m-d';
$labels = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];
break;

case 'month':
$startDate = new \DateTimeImmutable($dateParam . '-01');
$endDate = $startDate->modify('last day of this month');
$format = 'Y-m-d';
$labels = range(1, $endDate->format('d'));
break;

case 'year':
$startDate = new \DateTimeImmutable($dateParam . '-01-01');
$endDate = $startDate->modify('last day of December');
$format = 'Y-m';
$labels = ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Jun', 'Jul', 'Aoû', 'Sep', 'Oct', 'Nov', 'Déc'];
break;

default:
$startDate = new \DateTimeImmutable('first day of this month');
$endDate = new \DateTimeImmutable('last day of this month');
$format = 'Y-m-d';
$labels = range(1, $endDate->format('d'));
}

// Récupérer les challenges pour la période
$challenges = $challengeRepository->findChallengesByDateRange($user, $startDate, $endDate);

// Récupérer la progression des langues pour la période
$languageProgress = $userProgressRepository->findBy(['user' => $user]);

// Préparer les données pour le graphique
return $this->prepareCombinedChartData($challenges, $languageProgress, $period, $format, $labels);
}

private function prepareCombinedChartData(array $challenges, array $languageProgress,
string $period, string $format, array $labels): array
{
$data = [
'points' => [],
'goals_completed' => [],
'streak_days' => [],
'language_progress' => [],
'quiz_completed' => [],
'lessons_completed' => [],
'labels' => $labels
];

// Données des challenges
$currentStreak = 0;
foreach ($challenges as $challenge) {
$dateKey = $challenge->getChallengeDate()->format($format);

if ($challenge->isRewardClaimed()) {
$data['points'][$dateKey] = $challenge->getTotalPointsWithBonus();
$data['goals_completed'][$dateKey] = $challenge->getCompletedGoalsCount();
$currentStreak++;
} else {
$data['points'][$dateKey] = 0;
$data['goals_completed'][$dateKey] = 0;
$currentStreak = 0;
}

$data['streak_days'][$dateKey] = $currentStreak;
}

// Données de progression des langues (moyenne)
foreach ($languageProgress as $progress) {
// Calculer la progression par période
$progressValue = $progress->getProgressPercentage();
$data['language_progress'][] = $progressValue;

// Suivre les quiz complétés
if ($progress->isQuizPassed()) {
$data['quiz_completed'][] = 1;
}

// Suivre les leçons complétées
$data['lessons_completed'][] = $progress->getCompletedLessons();
}

// Calculer les moyennes pour les graphiques
$avgLanguageProgress = !empty($data['language_progress']) ?
array_sum($data['language_progress']) / count($data['language_progress']) : 0;

$totalQuizzes = !empty($data['quiz_completed']) ?
array_sum($data['quiz_completed']) : 0;

$totalLessons = !empty($data['lessons_completed']) ?
array_sum($data['lessons_completed']) : 0;

return [
'daily' => $data,
'summary' => [
'avg_language_progress' => round($avgLanguageProgress, 1),
'total_quizzes' => $totalQuizzes,
'total_lessons' => $totalLessons
]
];
}

private function getCombinedStats($user, DailyChallengeRepository $challengeRepository,
UserProgressRepository $userProgressRepository): array
{
// Statistiques des challenges
$challenges = $challengeRepository->findBy(['user' => $user]);
$completedChallenges = array_filter($challenges, fn($c) => $c->isRewardClaimed());

$challengeStats = [
'total_points' => array_sum(array_map(fn($c) => $c->getTotalPointsWithBonus(), $completedChallenges)),
'total_challenges' => count($challenges),
'completed_challenges' => count($completedChallenges),
'completion_rate' => count($challenges) > 0 ?
(count($completedChallenges) / count($challenges)) * 100 : 0,
'max_streak' => 0,
'current_streak' => 0
];

// Calculer la série
$currentStreak = 0;
$maxStreak = 0;
foreach ($challenges as $challenge) {
if ($challenge->isRewardClaimed()) {
$currentStreak++;
$maxStreak = max($maxStreak, $currentStreak);
} else {
$currentStreak = 0;
}
}
$challengeStats['max_streak'] = $maxStreak;
$challengeStats['current_streak'] = $currentStreak;

// Statistiques de progression des langues
$languageProgress = $userProgressRepository->findBy(['user' => $user]);

$languageStats = [
'total_languages' => count($languageProgress),
'completed_quizzes' => count(array_filter($languageProgress, fn($p) => $p->isQuizPassed())),
'total_lessons' => array_sum(array_map(fn($p) => $p->getCompletedLessons(), $languageProgress)),
'total_points' => array_sum(array_map(fn($p) => $p->getTotalPoints(), $languageProgress)),
'avg_progress' => !empty($languageProgress) ?
array_sum(array_map(fn($p) => $p->getProgressPercentage(), $languageProgress)) / count($languageProgress) : 0
];

// Statistiques combinées
return [
'challenges' => $challengeStats,
'languages' => $languageStats,
'combined' => [
'total_points_all' => $challengeStats['total_points'] + $languageStats['total_points'],
'total_activities' => $challengeStats['completed_challenges'] + $languageStats['completed_quizzes'] + $languageStats['total_lessons'],
'avg_daily_points' => $challengeStats['completed_challenges'] > 0 ?
$challengeStats['total_points'] / $challengeStats['completed_challenges'] : 0
]
];
}

private function getRecentRewards($user, DailyChallengeRepository $challengeRepository): array
{
$rewards = $challengeRepository->createQueryBuilder('dc')
->where('dc.user = :user')
->andWhere('dc.rewardClaimed = true')
->setParameter('user', $user)
->orderBy('dc.challengeDate', 'DESC')
->setMaxResults(10)
->getQuery()
->getResult();

return array_map(function($challenge) {
return [
'date' => $challenge->getChallengeDate()->format('Y-m-d'),
'points' => $challenge->getTotalPointsWithBonus(),
'goals' => $challenge->getCompletedGoalsCount() . '/' . $challenge->getTotalGoals(),
'streak' => $challenge->getCurrentStreak()
];
}, $rewards);
}

private function getLanguageProgressData($user, UserProgressRepository $userProgressRepository): array
{
$progress = $userProgressRepository->findBy(['user' => $user]);

return array_map(function($p) {
return [
'language' => $p->getLanguage(),
'level' => $p->getLevel(),
'progress' => $p->getProgressPercentage(),
'points' => $p->getTotalPoints(),
'lessons' => $p->getCompletedLessons(),
'quiz_passed' => $p->isQuizPassed(),
'quiz_score' => $p->getQuizScore(),
'unlocked' => $p->isUnlocked()
];
}, $progress);
}

private function getAchievements($user, DailyChallengeRepository $challengeRepository,
UserProgressRepository $userProgressRepository): array
{
$achievements = [];

// Récupérer toutes les données
$challenges = $challengeRepository->findBy(['user' => $user]);
$languageProgress = $userProgressRepository->findBy(['user' => $user]);

// Réalisation : Premier challenge complété
$completedChallenges = array_filter($challenges, fn($c) => $c->isRewardClaimed());
if (count($completedChallenges) > 0) {
$achievements[] = [
'title' => 'Premier Pas',
'description' => 'Compléter votre premier challenge quotidien',
'icon' => 'fas fa-star',
'date' => end($completedChallenges)->getChallengeDate()->format('Y-m-d'),
'points' => 50,
'unlocked' => true,
'type' => 'challenge'
];
}

// Réalisation : Premier quiz réussi
$passedQuizzes = array_filter($languageProgress, fn($p) => $p->isQuizPassed());
if (count($passedQuizzes) > 0) {
$achievements[] = [
'title' => 'Quiz Maître',
'description' => 'Réussir votre premier quiz',
'icon' => 'fas fa-brain',
'date' => date('Y-m-d'),
'points' => 75,
'unlocked' => true,
'type' => 'quiz'
];
}

// Réalisation : 1000 points totaux
$challengePoints = array_sum(array_map(fn($c) => $c->getTotalPointsWithBonus(), $completedChallenges));
$languagePoints = array_sum(array_map(fn($p) => $p->getTotalPoints(), $languageProgress));
$totalPoints = $challengePoints + $languagePoints;

if ($totalPoints >= 1000) {
$achievements[] = [
'title' => 'Chasseur de Points',
'description' => 'Atteindre 1000 points cumulés',
'icon' => 'fas fa-trophy',
'date' => date('Y-m-d'),
'points' => 100,
'unlocked' => true,
'type' => 'points'
];
}

// Réalisation : 3 langues en cours
if (count($languageProgress) >= 3) {
$achievements[] = [
'title' => 'Polyglotte',
'description' => 'Apprendre 3 langues simultanément',
'icon' => 'fas fa-language',
'date' => date('Y-m-d'),
'points' => 150,
'unlocked' => true,
'type' => 'language'
];
}

// Réalisation : Série de 7 jours
$maxStreak = 0;
$currentStreak = 0;
foreach ($challenges as $challenge) {
if ($challenge->isRewardClaimed()) {
$currentStreak++;
$maxStreak = max($maxStreak, $currentStreak);
} else {
$currentStreak = 0;
}
}

if ($maxStreak >= 7) {
$achievements[] = [
'title' => 'Série Hebdomadaire',
'description' => 'Maintenir une série de 7 jours consécutifs',
'icon' => 'fas fa-fire',
'date' => date('Y-m-d'),
'points' => 100,
'unlocked' => true,
'type' => 'streak'
];
}

// Réalisation : Niveau expert dans une langue
$expertLanguages = array_filter($languageProgress, fn($p) =>
strtolower($p->getLevel()) === 'expert' || $p->getProgressPercentage() >= 80);

if (count($expertLanguages) > 0) {
$achievements[] = [
'title' => 'Expert Linguistique',
'description' => 'Atteindre le niveau expert dans une langue',
'icon' => 'fas fa-graduation-cap',
'date' => date('Y-m-d'),
'points' => 200,
'unlocked' => true,
'type' => 'level'
];
}

return $achievements;
}

private function getChallengesForLanguage($user, string $language, DailyChallengeRepository $challengeRepository): array
{
// Ici vous pouvez filtrer les challenges par type de langue
// Par exemple, si vous avez stocké le type de langue dans les challenges
$challenges = $challengeRepository->findBy(['user' => $user]);

// Filtrer les challenges qui concernent cette langue (basé sur les objectifs)
$filteredChallenges = array_filter($challenges, function($challenge) use ($language) {
$goals = $challenge->getGoals();
foreach ($goals as $goal) {
if (stripos($goal['title'], $language) !== false ||
stripos($goal['description'], $language) !== false) {
return true;
}
}
return false;
});

return array_map(function($challenge) {
return [
'date' => $challenge->getChallengeDate()->format('Y-m-d'),
'completed' => $challenge->isRewardClaimed(),
'points' => $challenge->getTotalPointsWithBonus(),
'goals_completed' => $challenge->getCompletedGoalsCount()
];
}, $filteredChallenges);
}
}