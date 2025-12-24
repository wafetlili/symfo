<?php
// src/Repository/UserProgressRepository.php

namespace App\Repository;

use App\Entity\User;
use App\Entity\UserProgress;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<UserProgress>
 */
class UserProgressRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UserProgress::class);
    }

    public function findUserProgress(User $user, string $language, string $level): ?UserProgress
    {
        return $this->createQueryBuilder('up')
            ->where('up.user = :user')
            ->andWhere('up.language = :language')
            ->andWhere('up.level = :level')
            ->setParameter('user', $user)
            ->setParameter('language', $language)
            ->setParameter('level', $level)
            ->getQuery()
            ->getOneOrNullResult();
    }
    // src/Repository/UserProgressRepository.php

    public function getMonthlyProgressData(User $user, \DateTimeImmutable $startDate, \DateTimeImmutable $endDate, ?string $language = null): array
    {
        // Créer une requête pour récupérer les données
        $qb = $this->createQueryBuilder('up')
            ->where('up.user = :user')
            ->andWhere('up.updatedAt >= :startDate')
            ->andWhere('up.updatedAt <= :endDate')
            ->setParameter('user', $user)
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate);

        // Filtrer par langue si spécifiée
        if ($language) {
            $qb->andWhere('up.language = :language')
                ->setParameter('language', $language);
        }

        $progressEntries = $qb->orderBy('up.updatedAt', 'ASC')
            ->getQuery()
            ->getResult();

        // Préparer les données pour Chart.js
        return $this->prepareChartData($progressEntries, $startDate, $endDate);
    }

    private function prepareChartData(array $progressEntries, \DateTimeImmutable $startDate, \DateTimeImmutable $endDate): array
    {
        // Créer un tableau pour chaque mois
        $months = [];
        $currentDate = $startDate;

        while ($currentDate <= $endDate) {
            $monthKey = $currentDate->format('Y-m');
            $months[$monthKey] = [
                'label' => $currentDate->format('M Y'),
                'total_points' => 0,
                'avg_progress' => 0,
                'completed_lessons' => 0,
                'quiz_score' => 0,
                'language_count' => 0,
                'entries' => []
            ];
            $currentDate = $currentDate->modify('+1 month');
        }

        // Organiser les données par mois
        foreach ($progressEntries as $progress) {
            $monthKey = $progress->getUpdatedAt()->format('Y-m');

            if (isset($months[$monthKey])) {
                $months[$monthKey]['entries'][] = $progress;
                $months[$monthKey]['total_points'] += $progress->getTotalPoints();
                $months[$monthKey]['avg_progress'] += $progress->getProgressPercentage();
                $months[$monthKey]['completed_lessons'] += $progress->getCompletedLessons();
                $months[$monthKey]['quiz_score'] += $progress->getQuizScore() ?? 0;
                $months[$monthKey]['language_count']++;
            }
        }

        // Calculer les moyennes
        $labels = [];
        $pointsData = [];
        $progressData = [];
        $lessonsData = [];
        $quizData = [];

        foreach ($months as $monthKey => $data) {
            $labels[] = $data['label'];
            $pointsData[] = $data['total_points'];

            // Calculer la progression moyenne
            $avgProgress = $data['language_count'] > 0 ?
                $data['avg_progress'] / $data['language_count'] : 0;
            $progressData[] = round($avgProgress, 2);

            $lessonsData[] = $data['completed_lessons'];

            // Score moyen des quiz
            $avgQuizScore = $data['language_count'] > 0 ?
                $data['quiz_score'] / $data['language_count'] : 0;
            $quizData[] = round($avgQuizScore, 2);
        }

        return [
            'labels' => $labels,
            'datasets' => [
                [
                    'label' => 'Points Totaux',
                    'data' => $pointsData,
                    'borderColor' => '#4f46e5',
                    'backgroundColor' => 'rgba(79, 70, 229, 0.1)',
                    'yAxisID' => 'y',
                    'tension' => 0.4
                ],
                [
                    'label' => 'Progression Moyenne (%)',
                    'data' => $progressData,
                    'borderColor' => '#10b981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.1)',
                    'yAxisID' => 'y1',
                    'tension' => 0.4
                ],
                [
                    'label' => 'Leçons Complétées',
                    'data' => $lessonsData,
                    'borderColor' => '#f59e0b',
                    'backgroundColor' => 'rgba(245, 158, 11, 0.1)',
                    'yAxisID' => 'y2',
                    'tension' => 0.4,
                    'hidden' => true // Caché par défaut
                ],
                [
                    'label' => 'Score Quiz (%)',
                    'data' => $quizData,
                    'borderColor' => '#ec4899',
                    'backgroundColor' => 'rgba(236, 72, 153, 0.1)',
                    'yAxisID' => 'y1',
                    'tension' => 0.4,
                    'hidden' => true // Caché par défaut
                ]
            ],
            'summary' => [
                'total_points' => array_sum($pointsData),
                'avg_progress' => round(array_sum($progressData) / count($progressData), 2),
                'total_lessons' => array_sum($lessonsData),
                'avg_quiz_score' => round(array_sum($quizData) / count($quizData), 2)
            ]
        ];
    }

    public function findOrCreateDebutantProgress(User $user, string $language): UserProgress
    {
        $progress = $this->findOneBy([
            'user' => $user,
            'language' => $language,
            'level' => 'débutant'
        ]);

        if (!$progress) {
            $progress = new UserProgress();
            $progress->setUser($user);
            $progress->setLanguage($language);
            $progress->setLevel('débutant');
            $progress->setIsUnlocked(true); // Débutant toujours débloqué
            $progress->setCourseProgress([]);

            $this->getEntityManager()->persist($progress);
            $this->getEntityManager()->flush();
        }

        return $progress;
    }

    public function unlockNextLevel(User $user, string $language, string $currentLevel): ?UserProgress
    {
        $nextLevel = $this->getNextLevel($currentLevel);

        if (!$nextLevel) {
            return null;
        }

        $nextProgress = $this->findOneBy([
            'user' => $user,
            'language' => $language,
            'level' => $nextLevel
        ]);

        if (!$nextProgress) {
            $nextProgress = new UserProgress();
            $nextProgress->setUser($user);
            $nextProgress->setLanguage($language);
            $nextProgress->setLevel($nextLevel);
            $nextProgress->setIsUnlocked(true);
            $nextProgress->setCourseProgress([]);

            $this->getEntityManager()->persist($nextProgress);
        } else {
            $nextProgress->setIsUnlocked(true);
        }

        $this->getEntityManager()->flush();

        return $nextProgress;
    }

    private function getNextLevel(string $currentLevel): ?string
    {
        $levels = ['débutant', 'intermédiaire', 'avancé'];
        $currentIndex = array_search($currentLevel, $levels);

        return ($currentIndex !== false && isset($levels[$currentIndex + 1]))
            ? $levels[$currentIndex + 1]
            : null;
    }

    public function getUserProgressByLanguage(User $user, string $language): array
    {
        return $this->findBy([
            'user' => $user,
            'language' => $language
        ], ['level' => 'ASC']);
    }

    public function save(UserProgress $userProgress): void
    {
        $this->getEntityManager()->persist($userProgress);
        $this->getEntityManager()->flush();
    }
}