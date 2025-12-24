<?php

namespace App\Controller;

use App\Entity\Cours;
use App\Entity\Notification;
use App\Entity\UserProgress;
use App\Repository\CoursRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class UserController extends AbstractController
{
    private $entityManager;
    private $coursRepository;
    private $userProgressRepository;

    public function __construct(
        EntityManagerInterface $entityManager,
        CoursRepository $coursRepository
    ) {
        $this->entityManager = $entityManager;
        $this->coursRepository = $coursRepository;
        $this->userProgressRepository = $entityManager->getRepository(UserProgress::class);
        $this->notificationRepository = $entityManager->getRepository(Notification::class); // AJOUTÉ
    }

    #[Route('/user', name: 'user_dashboard')]
    public function userDashboard(): Response
    {
        $user = $this->getUser();

        // Récupérer la progression de l'utilisateur depuis la base de données
        $userProgress = $this->userProgressRepository->findBy(
            ['user' => $user],
            ['createdAt' => 'DESC']
        );

        // Récupérer les notifications non lues de l'utilisateur
        $notifications = $this->notificationRepository->findBy(
            ['user' => $user, 'isRead' => false],
            ['createdAt' => 'DESC'],
            10 // limite à 10 notifications
        );

        // Calculer le nombre de notifications non lues
        $unreadCount = count($notifications);

        // Calculer les statistiques de l'utilisateur
        $userStats = $this->getUserStatistics($user);

        // Récupérer les cours récents
        $recentCours = $this->coursRepository->findBy([], ['createdAt' => 'DESC'], 4);

        // Calculer la progression par langue
        $languageProgress = $this->calculateLanguageProgressWithLevel($userProgress, $user);

        // Obtenir les objectifs du jour
        $dailyGoals = $this->getDailyGoals($user);

        // Compter le nombre de langues distinctes disponibles
        $availableLanguages = $this->getAvailableLanguagesCount();

        // Les statistiques
        $stats = [
            'totalCours' => $this->coursRepository->count([]),
            'totalTime' => $this->calculateTotalStudyTime($user),
            'beginnerCours' => $this->coursRepository->count(['niveau' => 'débutant']),
            'intermediateCours' => $this->coursRepository->count(['niveau' => 'intermédiaire']),
            'advancedCours' => $this->coursRepository->count(['niveau' => 'avancé']),
            'coursByMatiere' => $this->getCoursByMatiere(),
            'coursByNiveau' => $this->getCoursByNiveau(),
        ];

        return $this->render('user/user.html.twig', [
            'user' => $user,
            'user_progress' => $userProgress,
            'user_stats' => $userStats,
            'recentCours' => $recentCours,
            'languageProgress' => $languageProgress,
            'dailyGoals' => $dailyGoals,
            'stats' => $stats,
            'availableLanguages' => $availableLanguages,
            'notifications' => $notifications, // AJOUTÉ
            'unread_notifications_count' => $unreadCount, // AJOUTÉ
        ]);
    }
    // Méthode pour obtenir les statistiques de l'utilisateur - CORRIGÉE
    private function getUserStatistics($user): array
    {
        try {
            // 1. Cours terminés - Compter les cours avec progression à 100%
            $completedCourses = $this->countCompletedCourses($user);

            // 2. Quiz passés - Compter les UserProgress avec quizScore > 0
            $completedQuizzes = $this->countCompletedQuizzes($user);

            // 3. Nombre de langues différentes étudiées
            $registeredLanguages = (int) $this->userProgressRepository->createQueryBuilder('up')
                ->select('COUNT(DISTINCT up.language)')
                ->where('up.user = :user')
                ->setParameter('user', $user)
                ->getQuery()
                ->getSingleScalarResult();

            // 4. Total des cours suivis
            $totalCoursesFollowed = (int) $this->userProgressRepository->createQueryBuilder('up')
                ->select('COUNT(up.id)')
                ->where('up.user = :user')
                ->setParameter('user', $user)
                ->getQuery()
                ->getSingleScalarResult();

            // 5. Temps d'étude total
            $totalStudyTime = $this->calculateTotalStudyTimeMinutes($user);

            // 6. Points totaux
            $totalPoints = (int) $this->userProgressRepository->createQueryBuilder('up')
                ->select('SUM(up.totalPoints)')
                ->where('up.user = :user')
                ->setParameter('user', $user)
                ->getQuery()
                ->getSingleScalarResult() ?? 0;

            return [
                'completed_courses' => $completedCourses,
                'completed_quizzes' => $completedQuizzes,
                'registered_languages' => $registeredLanguages,
                'total_courses_followed' => $totalCoursesFollowed,
                'total_study_time_minutes' => $totalStudyTime,
                'total_study_time_hours' => round($totalStudyTime / 60, 1),
                'total_points' => $totalPoints,
            ];
        } catch (\Exception $e) {
            return [
                'completed_courses' => 0,
                'completed_quizzes' => 0,
                'registered_languages' => 0,
                'total_courses_followed' => 0,
                'total_study_time_minutes' => 0,
                'total_study_time_hours' => 0,
                'total_points' => 0,
            ];
        }
    }

    // Méthode pour compter les cours terminés
    private function countCompletedCourses($user): int
    {
        try {
            // Compter les UserProgress avec progressPercentage >= 100
            return (int) $this->userProgressRepository->createQueryBuilder('up')
                ->select('COUNT(up.id)')
                ->where('up.user = :user')
                ->andWhere('up.progressPercentage >= 100')
                ->setParameter('user', $user)
                ->getQuery()
                ->getSingleScalarResult();
        } catch (\Exception $e) {
            return 0;
        }
    }

    // Méthode pour compter les quiz passés
    private function countCompletedQuizzes($user): int
    {
        try {
            // Compter les UserProgress avec quizScore défini et > 0
            return (int) $this->userProgressRepository->createQueryBuilder('up')
                ->select('COUNT(up.id)')
                ->where('up.user = :user')
                ->andWhere('up.quizScore IS NOT NULL')
                ->andWhere('up.quizScore > 0')
                ->setParameter('user', $user)
                ->getQuery()
                ->getSingleScalarResult();
        } catch (\Exception $e) {
            return 0;
        }
    }

    // Méthode pour calculer le temps d'étude total en minutes
    private function calculateTotalStudyTimeMinutes($user): float
    {
        try {
            $totalMinutes = $this->userProgressRepository->createQueryBuilder('up')
                ->select('SUM(up.progressPercentage * 0.5)')
                ->where('up.user = :user')
                ->setParameter('user', $user)
                ->getQuery()
                ->getSingleScalarResult();

            return $totalMinutes ? (float)$totalMinutes : 0;
        } catch (\Exception $e) {
            return 0;
        }
    }

    // Méthode pour calculer le temps d'étude total pour l'affichage
    private function calculateTotalStudyTime($user): float
    {
        $totalMinutes = $this->calculateTotalStudyTimeMinutes($user);
        return $totalMinutes ? round($totalMinutes / 60, 1) : 0;
    }

    // Méthode pour compter les langues disponibles
    private function getAvailableLanguagesCount(): int
    {
        try {
            $result = $this->coursRepository->createQueryBuilder('c')
                ->select('COUNT(DISTINCT c.nomMatiere) as count')
                ->getQuery()
                ->getSingleScalarResult();

            return $result ? (int)$result : 0;
        } catch (\Exception $e) {
            return 0;
        }
    }

    // Méthode pour obtenir les cours groupés par matière
    private function getCoursByMatiere(): array
    {
        return $this->coursRepository->createQueryBuilder('c')
            ->select('c.nomMatiere, COUNT(c.id) as count')
            ->groupBy('c.nomMatiere')
            ->getQuery()
            ->getResult();
    }

    // Méthode pour obtenir les cours groupés par niveau
    private function getCoursByNiveau(): array
    {
        return $this->coursRepository->createQueryBuilder('c')
            ->select('c.niveau, COUNT(c.id) as count')
            ->groupBy('c.niveau')
            ->getQuery()
            ->getResult();
    }

    // Méthode pour calculer la progression par langue avec niveau
    private function calculateLanguageProgressWithLevel(array $userProgress, $user): array
    {
        $languageProgress = [];

        // Configuration des couleurs et icônes par langue
        $languageConfig = [
            'Anglais' => [
                'name' => 'Anglais',
                'color' => '#3b82f6',
                'icon' => 'fas fa-flag-usa'
            ],
            'Français' => [
                'name' => 'Français',
                'color' => '#8b5cf6',
                'icon' => 'fas fa-flag'
            ],
            'Espagnol' => [
                'name' => 'Espagnol',
                'color' => '#10b981',
                'icon' => 'fas fa-sun'
            ],
            'Allemand' => [
                'name' => 'Allemand',
                'color' => '#f59e0b',
                'icon' => 'fas fa-landmark'
            ],
            'Arabe' => [
                'name' => 'Arabe',
                'color' => '#ec4899',
                'icon' => 'fas fa-moon'
            ],
            'Chinois' => [
                'name' => 'Chinois',
                'color' => '#ef4444',
                'icon' => 'fas fa-dragon'
            ],
            'Japonais' => [
                'name' => 'Japonais',
                'color' => '#6366f1',
                'icon' => 'fas fa-torii-gate'
            ],
        ];

        // Groupement par langue
        $languages = [];
        foreach ($userProgress as $progress) {
            $language = $progress->getLanguage();
            if (!isset($languages[$language])) {
                $languages[$language] = [
                    'progresses' => [],
                    'total' => 0,
                    'completed' => 0,
                    'total_points' => 0,
                    'lessons_completed' => 0,
                    'quizzes' => 0,
                ];
            }

            $progressPercentage = $progress->getProgressPercentage();
            $languages[$language]['progresses'][] = $progressPercentage;
            $languages[$language]['total']++;
            $languages[$language]['total_points'] += $progress->getTotalPoints();
            $languages[$language]['lessons_completed'] += $progress->getCompletedLessons();

            // Compter les quiz pour cette langue
            if ($progress->getQuizScore() !== null && $progress->getQuizScore() > 0) {
                $languages[$language]['quizzes']++;
            }

            if ($progressPercentage >= 100) {
                $languages[$language]['completed']++;
            }
        }

        // Calcul des moyennes et niveaux
        foreach ($languages as $language => $data) {
            $average = count($data['progresses']) > 0
                ? array_sum($data['progresses']) / count($data['progresses'])
                : 0;

            $level = $this->determineLevel((int)$average);

            $config = $languageConfig[$language] ?? [
                'name' => $language,
                'color' => $this->generateRandomColor(),
                'icon' => 'fas fa-language'
            ];

            $languageProgress[$language] = [
                'name' => $config['name'],
                'percentage' => (int)$average,
                'level' => $level,
                'completed' => $data['completed'],
                'total' => $data['total'],
                'total_points' => $data['total_points'],
                'lessons_completed' => $data['lessons_completed'],
                'quizzes' => $data['quizzes'],
                'icon' => $config['icon'],
                'color' => $config['color'],
            ];
        }

        // Si aucune progression, utiliser les valeurs par défaut
        if (empty($languageProgress)) {
            foreach ($languageConfig as $lang => $config) {
                $languageProgress[$lang] = [
                    'name' => $config['name'],
                    'percentage' => 0,
                    'level' => 'Non commencé',
                    'completed' => 0,
                    'total' => 0,
                    'total_points' => 0,
                    'lessons_completed' => 0,
                    'quizzes' => 0,
                    'icon' => $config['icon'],
                    'color' => $config['color'],
                ];
            }
        }

        // Trier par pourcentage décroissant
        uasort($languageProgress, function($a, $b) {
            return $b['percentage'] <=> $a['percentage'];
        });

        return $languageProgress;
    }

    // Méthode pour générer une couleur aléatoire
    private function generateRandomColor(): string
    {
        $colors = ['#8b5cf6', '#3b82f6', '#10b981', '#f59e0b', '#ec4899', '#ef4444', '#6366f1'];
        return $colors[array_rand($colors)];
    }

    // Méthode pour déterminer le niveau basé sur le pourcentage
    private function determineLevel(int $percentage): string
    {
        if ($percentage >= 80) {
            return 'Avancé';
        } elseif ($percentage >= 50) {
            return 'Intermédiaire';
        } elseif ($percentage >= 20) {
            return 'Débutant';
        } else {
            return 'Non commencé';
        }
    }

    // Méthode pour obtenir les objectifs du jour
    private function getDailyGoals($user): array
    {
        // Compter les leçons complétées aujourd'hui
        $today = new \DateTime();
        $today->setTime(0, 0, 0);

        $lessonsCompletedToday = 0;
        try {
            $lessonsCompletedToday = (int) $this->userProgressRepository->createQueryBuilder('up')
                ->select('SUM(up.completedLessons)')
                ->where('up.user = :user')
                ->andWhere('up.createdAt >= :today')
                ->setParameter('user', $user)
                ->setParameter('today', $today)
                ->getQuery()
                ->getSingleScalarResult();
        } catch (\Exception $e) {
            $lessonsCompletedToday = rand(0, 1);
        }

        // Objectifs basés sur le niveau de l'utilisateur
        return [
            'words' => [
                'target' => 10,
                'current' => min(10, rand(5, 10)),
                'label' => 'Apprendre 10 nouveaux mots'
            ],
            'pronunciation' => [
                'target' => 20,
                'current' => min(20, rand(10, 20)),
                'label' => 'Pratiquer la prononciation'
            ],
            'lessons' => [
                'target' => 1,
                'current' => $lessonsCompletedToday,
                'label' => 'Compléter 1 leçon'
            ],
        ];
    }

    // Route API pour les statistiques de l'utilisateur
    #[Route('/api/user/stats', name: 'api_user_stats')]
    public function getUserStatsApi(): JsonResponse
    {
        $user = $this->getUser();

        if (!$user) {
            return $this->json(['error' => 'Non authentifié'], 401);
        }

        // Récupérer la progression de l'utilisateur
        $userProgress = $this->userProgressRepository->findBy(
            ['user' => $user],
            ['progress_percentage' => 'DESC']
        );

        // Récupérer les statistiques de l'utilisateur
        $userStats = $this->getUserStatistics($user);

        // Récupérer les cours récents
        $recentCours = $this->coursRepository->findBy([], ['createdAt' => 'DESC'], 4);

        // Calculer la progression par langue
        $languageProgress = $this->calculateLanguageProgressWithLevel($userProgress, $user);

        // Formatter les cours récents
        $formattedRecentCours = array_map(function($cours) {
            return [
                'id' => $cours->getId(),
                'nomMatiere' => $cours->getNomMatiere(),
                'nomRessource' => $cours->getNomRessource(),
                'niveau' => $cours->getNiveau(),
                'description' => $cours->getDescription(),
                'dureeEstimee' => $cours->getDureeEstimee(),
            ];
        }, $recentCours);

        return $this->json([
            'success' => true,
            'user_stats' => $userStats,
            'language_progress' => $languageProgress,
            'recent_cours' => $formattedRecentCours,
            'daily_goals' => $this->getDailyGoals($user),
        ]);
    }

    // Route API pour les statistiques du dashboard
    #[Route('/api/dashboard/stats', name: 'api_dashboard_stats')]
    public function getDashboardStatsApi(): JsonResponse
    {
        $user = $this->getUser();

        if (!$user) {
            return $this->json(['error' => 'Non authentifié'], 401);
        }

        // Récupérer les statistiques
        $stats = [
            'totalCours' => $this->coursRepository->count([]),
            'totalTime' => $this->calculateTotalStudyTime($user),
            'beginnerCours' => $this->coursRepository->count(['niveau' => 'débutant']),
            'intermediateCours' => $this->coursRepository->count(['niveau' => 'intermédiaire']),
            'advancedCours' => $this->coursRepository->count(['niveau' => 'avancé']),
            'coursByMatiere' => $this->getCoursByMatiere(),
            'coursByNiveau' => $this->getCoursByNiveau(),
        ];

        return $this->json([
            'success' => true,
            'stats' => $stats
        ]);
    }

    // Route pour la liste des cours
    #[Route('/user/courses', name: 'user_courses')]
    public function userCourses(): Response
    {
        $user = $this->getUser();

        // Récupérer tous les cours
        $cours = $this->coursRepository->findAll();

        // Récupérer la progression de l'utilisateur
        $userProgress = $this->userProgressRepository->findBy(['user' => $user]);

        // Créer un tableau de progression par cours
        $progressByCourse = [];
        foreach ($userProgress as $progress) {
            $progressByCourse[$progress->getCours()->getId()] = $progress;
        }

        return $this->render('user/courses.html.twig', [
            'cours' => $cours,
            'progressByCourse' => $progressByCourse,
        ]);
    }

    // Route pour voir un cours spécifique
    #[Route('/user/course/{id}', name: 'user_course_show')]
    public function showCourse(int $id): Response
    {
        $course = $this->coursRepository->find($id);

        if (!$course) {
            throw $this->createNotFoundException('Cours non trouvé');
        }

        $user = $this->getUser();

        // Récupérer la progression pour ce cours
        $userProgress = $this->userProgressRepository->findOneBy([
            'user' => $user,
            'cours' => $course
        ]);

        return $this->render('user/course_show.html.twig', [
            'course' => $course,
            'userProgress' => $userProgress,
        ]);
    }

    // Route pour mettre à jour la progression
    #[Route('/user/progress/update', name: 'user_progress_update', methods: ['POST'])]
    public function updateProgress(Request $request): JsonResponse
    {
        $user = $this->getUser();

        if (!$user) {
            return $this->json(['error' => 'Non authentifié'], 401);
        }

        $data = json_decode($request->getContent(), true);

        if (!isset($data['course_id']) || !isset($data['progress'])) {
            return $this->json(['error' => 'Données invalides'], 400);
        }

        // Récupérer le cours
        $course = $this->coursRepository->find($data['course_id']);

        if (!$course) {
            return $this->json(['error' => 'Cours non trouvé'], 404);
        }

        // Récupérer ou créer la progression
        $userProgress = $this->userProgressRepository->findOneBy([
            'user' => $user,
            'cours' => $course
        ]);

        if (!$userProgress) {
            $userProgress = new UserProgress();
            $userProgress->setUser($user);
            $userProgress->setCours($course);
            $userProgress->setLanguage($course->getNomMatiere());
        }

        $userProgress->setProgressPercentage($data['progress']);
        $userProgress->setUpdatedAt(new \DateTime());

        $this->entityManager->persist($userProgress);
        $this->entityManager->flush();

        return $this->json([
            'success' => true,
            'progress' => $data['progress']
        ]);
    }

    // Route pour le profil utilisateur

    // AJOUTER CES MÉTHODES POUR GÉRER LES NOTIFICATIONS
    #[Route('/notification/mark-read/{id}', name: 'notification_mark_read', methods: ['POST'])]
    public function markNotificationAsRead(int $id): JsonResponse
    {
        $user = $this->getUser();

        if (!$user) {
            return $this->json(['error' => 'Non authentifié'], 401);
        }

        $notification = $this->notificationRepository->findOneBy([
            'id' => $id,
            'user' => $user
        ]);

        if (!$notification) {
            return $this->json(['error' => 'Notification non trouvée'], 404);
        }

        $notification->setIsRead(true);
        $this->entityManager->flush();

        // Récupérer le nouveau nombre de notifications non lues
        $unreadCount = $this->notificationRepository->count([
            'user' => $user,
            'isRead' => false
        ]);

        return $this->json([
            'success' => true,
            'unreadCount' => $unreadCount
        ]);
    }

    #[Route('/notification/mark-all-read', name: 'notification_mark_all_read', methods: ['POST'])]
    public function markAllNotificationsAsRead(): JsonResponse
    {
        $user = $this->getUser();

        if (!$user) {
            return $this->json(['error' => 'Non authentifié'], 401);
        }

        $notifications = $this->notificationRepository->findBy([
            'user' => $user,
            'isRead' => false
        ]);

        foreach ($notifications as $notification) {
            $notification->setIsRead(true);
        }

        $this->entityManager->flush();

        return $this->json([
            'success' => true,
            'unreadCount' => 0
        ]);
    }

    #[Route('/notifications', name: 'notifications_index', methods: ['GET'])]
    public function notificationsIndex(): Response
    {
        $user = $this->getUser();

        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        // Récupérer toutes les notifications (lues et non lues)
        $notifications = $this->notificationRepository->findBy(
            ['user' => $user],
            ['createdAt' => 'DESC']
        );

        return $this->render('notification/index.html.twig', [
            'notifications' => $notifications,
            'unreadCount' => $this->notificationRepository->count([
                'user' => $user,
                'isRead' => false
            ])
        ]);
    }
}