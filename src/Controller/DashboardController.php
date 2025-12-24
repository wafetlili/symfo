<?php

namespace App\Controller;

use App\Entity\Cours;
use App\Entity\UserProgress;
use App\Repository\CoursRepository;
use App\Repository\ProfileRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Doctrine\ORM\EntityManagerInterface;

class DashboardController extends AbstractController
{
    #[Route('/admin', name: 'app_admin_dashboard')]
    public function index(
        UserRepository $userRepository,
        CoursRepository $coursRepository,
        ProfileRepository $profileRepository
    ): Response {
        // 1. Calculer les statistiques des utilisateurs par rôle
        $userStats = $userRepository->countUsersByRole();
        $totalUsers = $userStats['total'];
        $learnersCount = $userStats['learners'];
        $adminsCount = $userStats['admins'];

        // 2. Calculer le nombre de cours
        $totalCourses = $coursRepository->count([]);

        // 3. Récupérer les statistiques de niveaux/langues
        $languageStats = $profileRepository->getLanguageLevelStats();

        // Préparation des données pour Chart.js
        $levels = ['Débutant', 'Intermédiaire', 'Avancé'];
        $chartData = [
            'labels' => array_keys($languageStats),
            'datasets' => [
                'Débutant' => ['label' => 'Débutant (A1/A2)', 'data' => [], 'backgroundColor' => 'rgba(255, 99, 132, 0.7)'],
                'Intermédiaire' => ['label' => 'Intermédiaire (B1/B2)', 'data' => [], 'backgroundColor' => 'rgba(54, 162, 235, 0.7)'],
                'Avancé' => ['label' => 'Avancé (C1/C2)', 'data' => [], 'backgroundColor' => 'rgba(75, 192, 192, 0.7)'],
            ]
        ];

        // Remplissage des datasets
        foreach ($chartData['labels'] as $langue) {
            foreach ($levels as $level) {
                $count = $languageStats[$langue][$level] ?? 0;
                $chartData['datasets'][$level]['data'][] = $count;
            }
        }

        $datasets = array_values($chartData['datasets']);

        // 4. Compter le nombre de langues disponibles
        $availableLanguages = $this->getAvailableLanguagesCount($coursRepository);

        // 5. Cours par niveau
        $coursesByLevel = $this->getCoursByNiveau($coursRepository);

        // 6. Cours par matière
        $coursesBySubject = $this->getCoursByMatiere($coursRepository);

        return $this->render('admin/admin.html.twig', [
            'totalUsers' => $totalUsers,
            'learnersCount' => $learnersCount,
            'adminsCount' => $adminsCount,
            'totalCourses' => $totalCourses,
            'availableLanguages' => $availableLanguages,
            'languageLabels' => json_encode($chartData['labels']),
            'languageDatasets' => json_encode($datasets),
            'coursesByLevel' => $coursesByLevel,
            'coursesBySubject' => $coursesBySubject,
        ]);
    }

    // Méthode pour compter les langues disponibles
    private function getAvailableLanguagesCount(CoursRepository $coursRepository): int
    {
        try {
            $result = $coursRepository->createQueryBuilder('c')
                ->select('COUNT(DISTINCT c.nomMatiere) as count')
                ->getQuery()
                ->getSingleScalarResult();

            return $result ? (int)$result : 0;
        } catch (\Exception $e) {
            return 0;
        }
    }

    // Méthode pour obtenir les cours groupés par matière
    private function getCoursByMatiere(CoursRepository $coursRepository): array
    {
        return $coursRepository->createQueryBuilder('c')
            ->select('c.nomMatiere, COUNT(c.id) as count')
            ->groupBy('c.nomMatiere')
            ->orderBy('count', 'DESC')
            ->getQuery()
            ->getResult();
    }

    // Méthode pour obtenir les cours groupés par niveau
    private function getCoursByNiveau(CoursRepository $coursRepository): array
    {
        return $coursRepository->createQueryBuilder('c')
            ->select('c.niveau, COUNT(c.id) as count')
            ->groupBy('c.niveau')
            ->orderBy('count', 'DESC')
            ->getQuery()
            ->getResult();
    }

    #[Route('/admin/users', name: 'app_admin_users')]
    public function userManagement(
        ProfileRepository $profileRepository,
        Request $request
    ): Response {
        $searchTerm = $request->query->get('search', '');
        $statusFilter = $request->query->get('status', 'all');

        // Récupérer les profils selon les filtres
        if (!empty($searchTerm)) {
            $profiles = $profileRepository->searchByTerm($searchTerm);
        } elseif ($statusFilter !== 'all') {
            $isActive = $statusFilter === 'active';
            $profiles = $profileRepository->findByStatus($isActive);
        } else {
            $profiles = $profileRepository->findAllWithRelations();
        }

        return $this->render('admin/userlist.html.twig', [
            'profiles' => $profiles,
            'searchTerm' => $searchTerm,
            'statusFilter' => $statusFilter,
        ]);
    }

    #[Route('/admin/users/{id}', name: 'app_admin_user_show')]
    public function showUser(int $id, ProfileRepository $profileRepository): Response
    {
        $profile = $profileRepository->findWithRelations($id);

        if (!$profile) {
            throw $this->createNotFoundException('Utilisateur non trouvé');
        }

        return $this->render('admin/show.html.twig', [
            'profile' => $profile,
        ]);
    }

    #[Route('/admin/courses', name: 'app_admin_courses')]
    public function courseManagement(CoursRepository $coursRepository): Response
    {
        $courses = $coursRepository->findAll();

        // Compter par langue
        $languages = $coursRepository->createQueryBuilder('c')
            ->select('c.nomMatiere, COUNT(c.id) as count')
            ->groupBy('c.nomMatiere')
            ->getQuery()
            ->getResult();

        // Compter par niveau
        $levels = $coursRepository->createQueryBuilder('c')
            ->select('c.niveau, COUNT(c.id) as count')
            ->groupBy('c.niveau')
            ->getQuery()
            ->getResult();

        return $this->render('admin/courses.html.twig', [
            'courses' => $courses,
            'languages' => $languages,
            'levels' => $levels,
        ]);
    }

    #[Route('/admin/analytics', name: 'app_admin_analytics')]
    public function analytics(
        UserRepository $userRepository,
        CoursRepository $coursRepository,
        ProfileRepository $profileRepository
    ): Response {
        // Statistiques générales
        $totalUsers = $userRepository->count([]);
        $totalCourses = $coursRepository->count([]);

        // Nouveaux utilisateurs ce mois-ci
        $startOfMonth = new \DateTime('first day of this month');
        $newUsersThisMonth = $userRepository->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->where('u.createdAt >= :startOfMonth')
            ->setParameter('startOfMonth', $startOfMonth)
            ->getQuery()
            ->getSingleScalarResult();

        // Nouveaux cours ce mois-ci
        $newCoursesThisMonth = $coursRepository->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->where('c.createdAt >= :startOfMonth')
            ->setParameter('startOfMonth', $startOfMonth)
            ->getQuery()
            ->getSingleScalarResult();

        // Langues les plus populaires
        $popularLanguages = $profileRepository->getMostPopularLanguages();

        // Distribution des niveaux
        $levelDistribution = $profileRepository->getLevelDistribution();

        return $this->render('admin/analytics.html.twig', [
            'totalUsers' => $totalUsers,
            'totalCourses' => $totalCourses,
            'newUsersThisMonth' => $newUsersThisMonth,
            'newCoursesThisMonth' => $newCoursesThisMonth,
            'popularLanguages' => $popularLanguages,
            'levelDistribution' => $levelDistribution,
        ]);
    }

    #[Route('/admin/api/stats', name: 'api_admin_stats')]
    public function getAdminStatsApi(
        UserRepository $userRepository,
        CoursRepository $coursRepository
    ): JsonResponse {
        // Statistiques pour le dashboard admin
        $stats = [
            'totalUsers' => $userRepository->count([]),
            'totalCourses' => $coursRepository->count([]),
            'availableLanguages' => $this->getAvailableLanguagesCount($coursRepository),
            'usersByRole' => $userRepository->countUsersByRole(),
            'coursesByLevel' => $this->getCoursByNiveau($coursRepository),
            'coursesBySubject' => $this->getCoursByMatiere($coursRepository),
        ];

        return $this->json([
            'success' => true,
            'stats' => $stats
        ]);
    }

    #[Route('/admin/api/users/chart', name: 'api_admin_users_chart')]
    public function getUsersChartData(UserRepository $userRepository): JsonResponse
    {
        // Données pour le graphique d'inscription des utilisateurs (30 derniers jours)
        $endDate = new \DateTime();
        $startDate = (clone $endDate)->modify('-30 days');

        $registrationData = $userRepository->getRegistrationsByDate($startDate, $endDate);

        // Formater les données pour Chart.js
        $labels = [];
        $data = [];

        $currentDate = clone $startDate;
        while ($currentDate <= $endDate) {
            $dateStr = $currentDate->format('Y-m-d');
            $labels[] = $currentDate->format('d M');
            $data[] = $registrationData[$dateStr] ?? 0;
            $currentDate->modify('+1 day');
        }

        return $this->json([
            'success' => true,
            'labels' => $labels,
            'data' => $data,
            'datasetLabel' => 'Inscriptions'
        ]);
    }

    #[Route('/admin/api/courses/chart', name: 'api_admin_courses_chart')]
    public function getCoursesChartData(CoursRepository $coursRepository): JsonResponse
    {
        // Données pour le graphique des cours créés (30 derniers jours)
        $endDate = new \DateTime();
        $startDate = (clone $endDate)->modify('-30 days');

        $coursesData = $coursRepository->getCreationsByDate($startDate, $endDate);

        // Formater les données pour Chart.js
        $labels = [];
        $data = [];

        $currentDate = clone $startDate;
        while ($currentDate <= $endDate) {
            $dateStr = $currentDate->format('Y-m-d');
            $labels[] = $currentDate->format('d M');
            $data[] = $coursesData[$dateStr] ?? 0;
            $currentDate->modify('+1 day');
        }

        return $this->json([
            'success' => true,
            'labels' => $labels,
            'data' => $data,
            'datasetLabel' => 'Cours créés'
        ]);
    }

    #[Route('/admin/api/languages/stats', name: 'api_admin_languages_stats')]
    public function getLanguagesStatsApi(CoursRepository $coursRepository): JsonResponse
    {
        $languages = $coursRepository->createQueryBuilder('c')
            ->select('c.nomMatiere as language, COUNT(c.id) as count')
            ->groupBy('c.nomMatiere')
            ->orderBy('count', 'DESC')
            ->getQuery()
            ->getResult();

        return $this->json([
            'success' => true,
            'languages' => $languages
        ]);
    }

    #[Route('/admin/api/levels/stats', name: 'api_admin_levels_stats')]
    public function getLevelsStatsApi(CoursRepository $coursRepository): JsonResponse
    {
        $levels = $coursRepository->createQueryBuilder('c')
            ->select('c.niveau as level, COUNT(c.id) as count')
            ->groupBy('c.niveau')
            ->orderBy('count', 'DESC')
            ->getQuery()
            ->getResult();

        return $this->json([
            'success' => true,
            'levels' => $levels
        ]);
    }
}