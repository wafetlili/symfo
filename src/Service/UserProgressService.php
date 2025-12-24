<?php
// src/Service/UserProgressService.php

namespace App\Service;

use App\Entity\User;
use App\Entity\UserProgress;
use App\Repository\UserProgressRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;

class UserProgressService
{
    public function __construct(
        private UserProgressRepository $userProgressRepository,
        private Security $security,
        private EntityManagerInterface $entityManager
    ) {}

    public function initializeUserProgress(string $language): array
    {
        /** @var User $user */
        $user = $this->security->getUser();

        if (!$user) {
            throw new \RuntimeException('Utilisateur non connecté');
        }

        // Créer seulement le niveau débutant initialement
        $debutantProgress = $this->userProgressRepository->findOrCreateDebutantProgress($user, $language);

        // Récupérer les autres niveaux s'ils existent
        $allProgress = $this->userProgressRepository->getUserProgressByLanguage($user, $language);

        $userProgress = [
            'débutant' => $debutantProgress,
            'intermédiaire' => null,
            'avancé' => null
        ];

        foreach ($allProgress as $progress) {
            $userProgress[$progress->getLevel()] = $progress;
        }

        return $userProgress;
    }

    public function isLevelUnlocked(string $language, string $level): bool
    {
        /** @var User $user */
        $user = $this->security->getUser();

        // Le niveau débutant est toujours débloqué
        if ($level === 'débutant') {
            return true;
        }

        $progress = $this->userProgressRepository->findUserProgress($user, $language, $level);

        return $progress && $progress->isUnlocked();
    }

    public function getProgressForLevel(string $language, string $level): ?UserProgress
    {
        /** @var User $user */
        $user = $this->security->getUser();

        return $this->userProgressRepository->findUserProgress($user, $language, $level);
    }


    public function startCourse(string $language, string $level, int $courseId, string $courseName): UserProgress
    {
        /** @var User $user */
        $user = $this->security->getUser();

        // Vérifier si le niveau existe et est débloqué
        $userProgress = $this->userProgressRepository->findUserProgress($user, $language, $level);

        if (!$userProgress) {
            throw new \RuntimeException('Ce niveau n\'est pas encore disponible.');
        }

        if (!$userProgress->isUnlocked()) {
            throw new \RuntimeException('Ce niveau est verrouillé. Complétez le niveau précédent.');
        }

        // Utiliser la méthode updateCourseProgress de l'entité pour une mise à jour sécurisée
        $userProgress->updateCourseProgress($courseId, [
            'started' => true,
            'last_accessed' => (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
            'course_name' => $courseName,
            'course_level' => $level
        ]);

        $this->entityManager->flush();

        return $userProgress;
    }

    public function completeQuiz(string $language, string $level, float $score): bool
    {
        /** @var User $user */
        $user = $this->security->getUser();

        $userProgress = $this->userProgressRepository->findUserProgress($user, $language, $level);

        if (!$userProgress) {
            return false;
        }

        $userProgress->setQuizScore($score);

        // Débloquer le niveau suivant si le score est suffisant
        if ($score >= 70.0) {
            $this->userProgressRepository->unlockNextLevel($user, $language, $level);
        }

        $this->entityManager->flush();

        return true;
    }

    public function isLevelCompleted(string $language, string $level): bool
    {
        /** @var User $user */
        $user = $this->security->getUser();

        $userProgress = $this->userProgressRepository->findUserProgress($user, $language, $level);

        return $userProgress && $userProgress->getQuizScore() !== null && $userProgress->getQuizScore() >= 70;
    }

    public function getLevelCompletionStatus(string $language): array
    {
        /** @var User $user */
        $user = $this->security->getUser();

        $completionStatus = [
            'débutant' => false,
            'intermédiaire' => false,
            'avancé' => false
        ];

        $allProgress = $this->userProgressRepository->getUserProgressByLanguage($user, $language);

        foreach ($allProgress as $progress) {
            if ($progress->getQuizScore() !== null && $progress->getQuizScore() >= 70) {
                $completionStatus[$progress->getLevel()] = true;
            }
        }

        return $completionStatus;
    }

    public function getQuizScore(string $language, string $level): ?float
    {
        /** @var User $user */
        $user = $this->security->getUser();

        $progress = $this->userProgressRepository->findUserProgress($user, $language, $level);

        return $progress ? $progress->getQuizScore() : null;
    }

    // src/Service/UserProgressService.php

    public function updateCourseProgress(string $language, string $level, int $courseId, array $progressData): UserProgress
    {
        $user = $this->security->getUser();

        if (!$user) {
            throw new \RuntimeException('Utilisateur non authentifié');
        }

        // Récupérer la progression existante
        $userProgress = $this->userProgressRepository->findOneBy([
            'user' => $user,
            'language' => $language
        ]);

        if (!$userProgress) {
            // Créer une nouvelle progression
            $userProgress = new UserProgress();
            $userProgress->setUser($user);
            $userProgress->setLanguage($language);
            $userProgress->setCreatedAt(new \DateTime());
        }

        // Mettre à jour la progression du cours spécifique
        $progressArray = $userProgress->getProgress() ?? [];

        // Créer ou mettre à jour les données du cours
        $progressArray[$level] = $progressArray[$level] ?? [];
        $progressArray[$level][$courseId] = array_merge(
            $progressArray[$level][$courseId] ?? [],
            $progressData
        );

        // Recalculer la progression totale du niveau
        $levelProgress = $this->calculateLevelProgress($progressArray[$level] ?? []);
        $progressArray[$level]['_level_progress'] = $levelProgress;

        // Mettre à jour l'entité
        $userProgress->setProgress($progressArray);
        $userProgress->setUpdatedAt(new \DateTime());

        $this->entityManager->persist($userProgress);
        $this->entityManager->flush();

        return $userProgress;
    }

    private function calculateLevelProgress(array $levelProgress): array
    {
        $totalCourses = count($levelProgress) - 1; // -1 pour exclure _level_progress
        $completedCourses = 0;
        $totalPercentage = 0;

        foreach ($levelProgress as $courseId => $data) {
            if ($courseId === '_level_progress') continue;

            if (isset($data['progress_percentage'])) {
                $totalPercentage += $data['progress_percentage'];
                if ($data['progress_percentage'] >= 100) {
                    $completedCourses++;
                }
            }
        }

        $averagePercentage = $totalCourses > 0 ? $totalPercentage / $totalCourses : 0;

        return [
            'average_percentage' => round($averagePercentage, 2),
            'completed_courses' => $completedCourses,
            'total_courses' => $totalCourses,
            'is_completed' => ($completedCourses >= $totalCourses && $totalCourses > 0)
        ];
    }

    public function markCourseAsCompleted(string $language, string $level, int $courseId): void
    {
        /** @var User $user */
        $user = $this->security->getUser();

        if (!$user) {
            throw new \RuntimeException('Utilisateur non authentifié');
        }

        $userProgress = $this->userProgressRepository->findUserProgress($user, $language, $level);

        if (!$userProgress) {
            // Créer la progression si elle n'existe pas
            $userProgress = new UserProgress();
            $userProgress->setUser($user);
            $userProgress->setLanguage($language);
            $userProgress->setLevel($level);
            $userProgress->setCreatedAt(new \DateTime());
            $userProgress->setUnlocked(true); // Par défaut débloqué

            // Initialiser les données de progression
            $progressData = [];
            $this->entityManager->persist($userProgress);
        }

        // Mettre à jour la progression du cours
        $userProgress->updateCourseProgress($courseId, [
            'progress_percentage' => 100,
            'completed' => true,
            'completed_at' => (new \DateTime())->format('Y-m-d H:i:s'),
            'points_earned' => 100,
            'last_accessed' => (new \DateTime())->format('Y-m-d H:i:s'),
            'course_id' => $courseId
        ]);

        $this->entityManager->flush();
    }

    public function getCompletedCoursesCount(string $language, string $level): int
    {
        /** @var User $user */
        $user = $this->security->getUser();

        $userProgress = $this->userProgressRepository->findUserProgress($user, $language, $level);

        if (!$userProgress) {
            return 0;
        }

        $progress = $userProgress->getCourseProgress() ?? [];
        $completedCount = 0;

        foreach ($progress as $courseId => $courseData) {
            if (is_array($courseData) && isset($courseData['completed']) && $courseData['completed'] === true) {
                $completedCount++;
            } elseif (is_array($courseData) && isset($courseData['progress_percentage']) && $courseData['progress_percentage'] >= 100) {
                $completedCount++;
            }
        }

        return $completedCount;
    }
}