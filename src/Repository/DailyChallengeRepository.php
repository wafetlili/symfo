<?php
// src/Repository/DailyChallengeRepository.php

namespace App\Repository;

use App\Entity\DailyChallenge;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class DailyChallengeRepository extends ServiceEntityRepository
{
public function __construct(ManagerRegistry $registry)
{
parent::__construct($registry, DailyChallenge::class);
}

public function findTodaysChallenge(User $user): ?DailyChallenge
{
$today = new \DateTimeImmutable();

return $this->createQueryBuilder('dc')
->where('dc.user = :user')
->andWhere('dc.challengeDate = :today')
->setParameter('user', $user)
->setParameter('today', $today->format('Y-m-d'))
->getQuery()
->getOneOrNullResult();
}

public function findChallengeByDate(User $user, \DateTimeInterface $date): ?DailyChallenge
{
return $this->createQueryBuilder('dc')
->where('dc.user = :user')
->andWhere('dc.challengeDate = :date')
->setParameter('user', $user)
->setParameter('date', $date->format('Y-m-d'))
->getQuery()
->getOneOrNullResult();
}

public function findChallengesByDateRange(User $user, \DateTimeInterface $start, \DateTimeInterface $end): array
{
return $this->createQueryBuilder('dc')
->where('dc.user = :user')
->andWhere('dc.challengeDate BETWEEN :start AND :end')
->setParameter('user', $user)
->setParameter('start', $start->format('Y-m-d'))
->setParameter('end', $end->format('Y-m-d'))
->orderBy('dc.challengeDate', 'DESC')
->getQuery()
->getResult();
}

public function getCurrentStreak(User $user): int
{
$today = new \DateTimeImmutable();
$streak = 0;

for ($i = 0; $i < 365; $i++) {
$date = $today->modify('-' . $i . ' days');
$challenge = $this->findChallengeByDate($user, $date);

if ($challenge && $challenge->isRewardClaimed()) {
$streak++;
} else {
break;
}
}

return $streak;
}

public function getTotalPoints(User $user): int
{
$result = $this->createQueryBuilder('dc')
->select('SUM(dc.earnedPoints + dc.streakBonus) as totalPoints')
->where('dc.user = :user')
->andWhere('dc.rewardClaimed = true')
->setParameter('user', $user)
->getQuery()
->getSingleScalarResult();

return $result ? (int) $result : 0;
}

public function getMonthlyStats(User $user, \DateTimeInterface $month): array
{
$start = new \DateTimeImmutable($month->format('Y-m-01'));
$end = $start->modify('last day of this month');

$challenges = $this->findChallengesByDateRange($user, $start, $end);

$stats = [
'total_challenges' => count($challenges),
'completed_challenges' => 0,
'total_points' => 0,
'total_goals_completed' => 0,
'streak' => 0,
'challenges_by_date' => []
];

foreach ($challenges as $challenge) {
if ($challenge->isRewardClaimed()) {
$stats['completed_challenges']++;
$stats['total_points'] += $challenge->getTotalPointsWithBonus();
$stats['total_goals_completed'] += $challenge->getCompletedGoalsCount();
}

$stats['challenges_by_date'][$challenge->getChallengeDate()->format('Y-m-d')] = [
'completed' => $challenge->isRewardClaimed(),
'points' => $challenge->getTotalPointsWithBonus(),
'goals_completed' => $challenge->getCompletedGoalsCount(),
'total_goals' => $challenge->getTotalGoals()
];
}

return $stats;
}

public function createOrGetTodaysChallenge(User $user): DailyChallenge
{
$today = new \DateTimeImmutable();
$challenge = $this->findTodaysChallenge($user);

if (!$challenge) {
$challenge = new DailyChallenge();
$challenge->setUser($user);
$challenge->setChallengeDate($today);

// Générer les objectifs du jour
$goals = $this->generateDailyGoals($user);
$challenge->setGoals($goals);

// Calculer la série actuelle
$streak = $this->getCurrentStreak($user);
$challenge->setCurrentStreak($streak);

$this->getEntityManager()->persist($challenge);
$this->getEntityManager()->flush();
}

return $challenge;
}

private function generateDailyGoals(User $user): array
{
$goalTemplates = [
[
'type' => 'vocabulary',
'templates' => [
'Apprendre {number} nouveaux mots en {language}',
'Réviser {number} mots de vocabulaire',
'Créer {number} flashcards'
],
'points_range' => [10, 20],
'icon' => 'book'
],
[
'type' => 'course',
'templates' => [
'Compléter {number} leçon(s)',
'Finir le chapitre sur {topic}',
'Revoir {number} leçons précédentes'
],
'points_range' => [15, 25],
'icon' => 'graduation-cap'
],
[
'type' => 'quiz',
'templates' => [
'Passer {number} quiz',
'Obtenir au moins {percent}% à un quiz',
'Réussir {number} quiz consécutifs'
],
'points_range' => [20, 30],
'icon' => 'brain'
],
[
'type' => 'practice',
'templates' => [
'Pratiquer la prononciation pendant {number} minutes',
'Écouter {number} podcast(s) en {language}',
'Regarder une vidéo en {language} avec sous-titres'
],
'points_range' => [5, 15],
'icon' => 'microphone'
],
[
'type' => 'conversation',
'templates' => [
'Participer à une conversation en {language}',
'Écrire {number} phrases en {language}',
'Lire un article en {language}'
],
'points_range' => [10, 20],
'icon' => 'comments'
]
];

// Récupérer les langues de l'utilisateur
$userLanguages = $this->getUserLanguages($user);
$primaryLanguage = !empty($userLanguages) ? $userLanguages[0] : 'Anglais';

$goals = [];
$goalCount = rand(3, 5);

for ($i = 0; $i < $goalCount; $i++) {
$goalType = $goalTemplates[array_rand($goalTemplates)];
$template = $goalType['templates'][array_rand($goalType['templates'])];

// Remplacer les placeholders
$title = str_replace(
['{number}', '{language}', '{percent}', '{topic}'],
[
rand(1, 3),
$primaryLanguage,
rand(70, 90),
['grammaire', 'vocabulaire', 'conjugaison', 'prononciation'][rand(0, 3)]
],
$template
);

$points = rand($goalType['points_range'][0], $goalType['points_range'][1]);
$goalId = uniqid('goal_');

$goals[] = [
'id' => $goalId,
'title' => $title,
'type' => $goalType['type'],
'points' => $points,
'icon' => $goalType['icon'],
'description' => $this->getGoalDescription($goalType['type'])
];
}

return $goals;
}

private function getUserLanguages(User $user): array
{
// Implémentez cette méthode selon votre structure
return ['Anglais', 'Espagnol', 'Français'];
}

private function getGoalDescription(string $type): string
{
$descriptions = [
'vocabulary' => 'Élargissez votre vocabulaire pour mieux vous exprimer.',
'course' => 'Avancez dans votre parcours d\'apprentissage.',
'quiz' => 'Testez vos connaissances et mesurez vos progrès.',
'practice' => 'La pratique régulière est la clé de la réussite.',
'conversation' => 'Améliorez vos compétences de communication.'
];

return $descriptions[$type] ?? 'Objectif quotidien pour améliorer vos compétences linguistiques.';
}
}