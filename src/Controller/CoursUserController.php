<?php

namespace App\Controller;

use App\Entity\Cours;
use App\Entity\Notification;
use App\Entity\QuizResult;
use App\Entity\UserProgress;
use App\Entity\Profile;
use App\Repository\CoursRepository;
use App\Repository\UserProgressRepository;
use App\Service\UserProgressService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/courss')]
class CoursUserController extends AbstractController
{
    private $coursRepository;
    private $entityManager;
    private $notificationRepository;
    private $userProgressRepository;

    public function __construct(
        CoursRepository $coursRepository,
        EntityManagerInterface $entityManager
    ) {
        $this->coursRepository = $coursRepository;
        $this->entityManager = $entityManager;
        $this->notificationRepository = $entityManager->getRepository(Notification::class);
        $this->userProgressRepository = $entityManager->getRepository(UserProgress::class);
    }

    #[Route('/', name: 'app_user_cours_index', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function index(): Response
    {
        $user = $this->getUser();

        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        $allCourses = $this->coursRepository->findAll();
        $coursesByLanguage = [];

        foreach ($allCourses as $course) {
            $language = $course->getNomMatiere();
            if (!isset($coursesByLanguage[$language])) {
                $coursesByLanguage[$language] = [];
            }
            $coursesByLanguage[$language][] = $course;
        }

        // Récupérer le nombre de notifications non lues
        $unreadCount = 0;
        $notifications = [];
        if ($user) {
            $notifications = $this->notificationRepository->findBy(
                ['user' => $user, 'isRead' => false],
                ['createdAt' => 'DESC'],
                10
            );
            $unreadCount = count($notifications);
        }

        // Récupérer la progression des langues (pour la sidebar)
        $userProgress = $this->userProgressRepository->findBy(['user' => $user]);
        $languageProgress = $this->calculateLanguageProgressWithLevel($userProgress, $user);

        return $this->render('cours/index.html.twig', [
            'coursesByLanguage' => $coursesByLanguage,
            'notifications' => $notifications,
            'unread_notifications_count' => $unreadCount,
            'languageProgress' => $languageProgress,
            'user' => $user,
        ]);
    }

    #[Route('/{language}', name: 'app_user_cours_language', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function showLanguageCourses(
        string $language,
        UserProgressService $progressService
    ): Response
    {
        $user = $this->getUser();

        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        $allCourses = $this->coursRepository->findBy(['nomMatiere' => $language]);
        $coursesByLevel = [
            'débutant' => [],
            'intermédiaire' => [],
            'avancé' => []
        ];

        foreach ($allCourses as $course) {
            $level = $course->getNiveau();
            if (isset($coursesByLevel[$level])) {
                $coursesByLevel[$level][] = $course;
            }
        }

        // Récupérer la progression de l'utilisateur
        $userProgress = $progressService->initializeUserProgress($language);
        $levelCompletion = $progressService->getLevelCompletionStatus($language);

        // Récupérer le nombre de notifications non lues
        $unreadCount = 0;
        $notifications = [];
        if ($user) {
            $notifications = $this->notificationRepository->findBy(
                ['user' => $user, 'isRead' => false],
                ['createdAt' => 'DESC'],
                10
            );
            $unreadCount = count($notifications);
        }

        // Récupérer la progression des langues (pour la sidebar)
        $userProgressAll = $this->userProgressRepository->findBy(['user' => $user]);
        $languageProgress = $this->calculateLanguageProgressWithLevel($userProgressAll, $user);

        return $this->render('cours/language.html.twig', [
            'language' => $language,
            'coursesByLevel' => $coursesByLevel,
            'userProgress' => $userProgress,
            'levelCompletion' => $levelCompletion,
            'progressService' => $progressService,
            'notifications' => $notifications,
            'unread_notifications_count' => $unreadCount,
            'languageProgress' => $languageProgress,
            'user' => $user,
        ]);
    }

    #[Route('/{id}/open-pdf', name: 'app_user_cours_open_pdf', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function openPdf(Cours $course): Response
    {
        $user = $this->getUser();

        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        try {
            // Récupérer le chemin du fichier PDF
            $filename = $course->getFichierPdf();
            if (!$filename) {
                throw new \RuntimeException('Aucun fichier PDF disponible pour ce cours.');
            }

            // Chemin complet du fichier
            $filePath = $this->getParameter('kernel.project_dir') . '/public/uploads/cours/' . $filename;

            if (!file_exists($filePath)) {
                throw new \RuntimeException('Le fichier PDF n\'existe pas.');
            }

            // Retourner le PDF pour affichage dans une nouvelle fenêtre
            $response = new Response(file_get_contents($filePath));
            $response->headers->set('Content-Type', 'application/pdf');
            $response->headers->set('Content-Disposition', 'inline; filename="' . $this->sanitizeFilename($course->getNomMatiere()) . '_' . $this->sanitizeFilename($course->getNiveau()) . '.pdf"');

            return $response;

        } catch (\Exception $e) {
            $this->addFlash('error', $e->getMessage());
            return $this->redirectToRoute('app_user_cours_level', [
                'language' => $course->getNomMatiere(),
                'niveau' => $course->getNiveau()
            ]);
        }
    }

    /**
     * Nettoie le nom de fichier pour enlever les caractères spéciaux
     */
    private function sanitizeFilename(string $filename): string
    {
        // Remplace les espaces par des underscores et enlève les caractères spéciaux
        $filename = preg_replace('/[^a-zA-Z0-9_-]/', '_', $filename);
        return trim($filename, '_');
    }
    #[Route('/{id}/mark-started', name: 'app_user_cours_mark_started', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function markCourseAsStarted(
        Cours $course,
        UserProgressService $progressService
    ): JsonResponse {
        try {
            $language = $course->getNomMatiere();
            $level = $course->getNiveau();

            $userProgress = $progressService->startCourse(
                $language,
                $level,
                $course->getId(),
                $course->getNomMatiere()
            );

            // Récupérer la progression mise à jour
            $courseProgress = $userProgress->getProgressForCourse($course->getId());

            return $this->json([
                'success' => true,
                'message' => 'Cours marqué comme commencé',
                'progress' => $courseProgress
            ]);

        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    #[Route('/{language}/{niveau}', name: 'app_user_cours_level', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function showLevelCourses(
        string $language,
        string $niveau,
        UserProgressService $progressService
    ): Response {
        $user = $this->getUser();

        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        $courses = $this->coursRepository->findBy([
            'nomMatiere' => $language,
            'niveau' => $niveau
        ]);

        // Récupérer la progression pour le niveau spécifique
        $levelProgress = $progressService->getProgressForLevel($language, $niveau);

        // Vérifier si le niveau est débloqué
        if (!$progressService->isLevelUnlocked($language, $niveau)) {
            $this->addFlash('error', 'Ce niveau est verrouillé. Complétez le niveau précédent pour y accéder.');
            return $this->redirectToRoute('app_user_cours_language', ['language' => $language]);
        }

        // Récupérer le nombre de notifications non lues
        $unreadCount = 0;
        $notifications = [];
        if ($user) {
            $notifications = $this->notificationRepository->findBy(
                ['user' => $user, 'isRead' => false],
                ['createdAt' => 'DESC'],
                10
            );
            $unreadCount = count($notifications);
        }

        // Récupérer la progression des langues (pour la sidebar)
        $userProgressAll = $this->userProgressRepository->findBy(['user' => $user]);
        $languageProgress = $this->calculateLanguageProgressWithLevel($userProgressAll, $user);

        return $this->render('cours/level.html.twig', [
            'language' => $language,
            'niveau' => $niveau,
            'courses' => $courses,
            'userProgress' => $levelProgress,
            'notifications' => $notifications,
            'unread_notifications_count' => $unreadCount,
            'languageProgress' => $languageProgress,
            'user' => $user,
        ]);
    }
    #[Route('/{id}/start', name: 'app_user_cours_start', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function startCourse(
        Cours $course,
        UserProgressService $progressService,
        Request $request
    ): Response {
        try {
            $language = $course->getNomMatiere();
            $level = $course->getNiveau();

            $userProgress = $progressService->startCourse(
                $language,
                $level,
                $course->getId(),
                $course->getNomMatiere()
            );

            $this->addFlash('success', sprintf(
                'Vous avez commencé le cours "%s" !',
                $course->getNomMatiere()
            ));

            return $this->redirectToRoute('app_user_cours_study', ['id' => $course->getId()]);

        } catch (\Exception $e) {
            $this->addFlash('error', $e->getMessage());
            return $this->redirectToRoute('app_user_cours_language', ['language' => $course->getNomMatiere()]);
        }
    }

    #[Route('/{id}/study', name: 'app_user_cours_study', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function studyCourse(
        Cours $course,
        Request $request,
        UserProgressService $progressService
    ): Response {
        $user = $this->getUser();
        $language = $course->getNomMatiere();
        $level = $course->getNiveau();

        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        // Vérifier l'accès au niveau
        if (!$progressService->isLevelUnlocked($language, $level)) {
            $this->addFlash('error', 'Ce niveau est verrouillé.');
            return $this->redirectToRoute('app_user_cours_language', ['language' => $language]);
        }

        // Récupérer la progression pour ce niveau
        $userProgress = $progressService->getProgressForLevel($language, $level);
        if (!$userProgress) {
            $this->addFlash('error', 'Progression non trouvée pour ce niveau.');
            return $this->redirectToRoute('app_user_cours_language', ['language' => $language]);
        }

        // Récupérer la progression du cours
        $courseProgress = $userProgress->getProgressForCourse($course->getId());

        // Si le cours n'est pas encore commencé, le démarrer
        if (!$courseProgress || !$courseProgress['started']) {
            $userProgress = $progressService->startCourse(
                $language,
                $level,
                $course->getId(),
                $course->getNomMatiere()
            );
            $courseProgress = $userProgress->getProgressForCourse($course->getId());
        }

        // Simuler le contenu du PDF
        $pdfContent = $this->simulatePdfContent($course);

        // Gérer la complétion de section
        if ($request->isMethod('POST')) {
            if ($request->request->has('complete_section')) {
                $sectionId = (int) $request->request->get('section_id');

                if (!in_array($sectionId, $courseProgress['completed_sections'])) {
                    $courseProgress['completed_sections'][] = $sectionId;
                    $courseProgress['points_earned'] += 10;
                    $courseProgress['current_section'] = $sectionId;

                    // Calculer le pourcentage de progression
                    $totalSections = count($pdfContent['sections'] ?? []);
                    if ($totalSections > 0) {
                        $courseProgress['progress_percentage'] =
                            (count($courseProgress['completed_sections']) / $totalSections) * 100;
                    }

                    // Mettre à jour la progression
                    $progressService->updateCourseProgress($language, $level, $course->getId(), $courseProgress);

                    $this->addFlash('success',
                        "Section complétée ! +10 points. " .
                        "Progression: " . round($courseProgress['progress_percentage']) . "%"
                    );

                    return $this->redirectToRoute('app_user_cours_study', ['id' => $course->getId()]);
                }
            } elseif ($request->request->has('complete_course')) {
                // Marquer le cours comme complété à 100%
                $courseProgress['progress_percentage'] = 100;
                $courseProgress['points_earned'] = 100;
                $courseProgress['completed_sections'] = [1, 2, 3, 4, 5]; // Toutes les sections

                $progressService->updateCourseProgress($language, $level, $course->getId(), $courseProgress);

                $this->addFlash('success', 'Félicitations ! Vous avez terminé ce cours !');
                return $this->redirectToRoute('app_user_cours_level', [
                    'language' => $language,
                    'niveau' => $level
                ]);
            }
        }

        // Récupérer le nombre de notifications non lues
        $unreadCount = 0;
        $notifications = [];
        if ($user) {
            $notifications = $this->notificationRepository->findBy(
                ['user' => $user, 'isRead' => false],
                ['createdAt' => 'DESC'],
                10
            );
            $unreadCount = count($notifications);
        }

        // Récupérer la progression des langues (pour la sidebar)
        $userProgressAll = $this->userProgressRepository->findBy(['user' => $user]);
        $languageProgress = $this->calculateLanguageProgressWithLevel($userProgressAll, $user);

        return $this->render('cours/study.html.twig', [
            'course' => $course,
            'pdf_content' => $pdfContent,
            'user_progress' => $courseProgress,
            'sections' => $pdfContent['sections'] ?? [],
            'notifications' => $notifications,
            'unread_notifications_count' => $unreadCount,
            'languageProgress' => $languageProgress,
            'user' => $user,
        ]);
    }
    #[Route('/{language}/{niveau}/quiz/results/{quiz_id}', name: 'app_user_cours_quiz_results', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function showQuizResults(
        string $language,
        string $niveau,
        int $quiz_id,
        EntityManagerInterface $entityManager
    ): Response {
        $user = $this->getUser();

        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        // Récupérer le résultat du quiz
        $quizResult = $entityManager->getRepository(QuizResult::class)->findOneBy([
            'id' => $quiz_id,
            'user' => $user
        ]);

        if (!$quizResult) {
            $this->addFlash('error', 'Résultats du quiz non trouvés.');
            return $this->redirectToRoute('app_user_cours_language', ['language' => $language]);
        }

        // Récupérer la progression pour les stats
        $userProgress = $entityManager->getRepository(UserProgress::class)->findOneBy([
            'user' => $user,
            'language' => $language,
            'level' => $niveau
        ]);

        // Récupérer les notifications
        $notifications = $this->notificationRepository->findBy(
            ['user' => $user, 'isRead' => false],
            ['createdAt' => 'DESC'],
            10
        );
        $unreadCount = count($notifications);

        // Récupérer la progression des langues
        $userProgressAll = $this->userProgressRepository->findBy(['user' => $user]);
        $languageProgress = $this->calculateLanguageProgressWithLevel($userProgressAll, $user);

        // Points d'amélioration
        $improvementPoints = $this->getImprovementPoints($quizResult);

        return $this->render('cours/quiz_results.html.twig', [
            'language' => $language,
            'niveau' => $niveau,
            'quiz_result' => $quizResult,
            'user_progress' => $userProgress,
            'passed' => $quizResult->getScore() >= 70,
            'improvement_points' => $improvementPoints,
            'next_level' => $this->getNextLevel($niveau),
            'notifications' => $notifications,
            'unread_notifications_count' => $unreadCount,
            'languageProgress' => $languageProgress,
            'user' => $user,
        ]);
    }

    private function getImprovementPoints(QuizResult $quizResult): array
    {
        $points = [];
        $score = $quizResult->getScore();
        $answers = $quizResult->getAnswers() ?? [];

        if ($score < 70) {
            $points[] = 'Revoir les bases de grammaire';
            $points[] = 'Pratiquer davantage le vocabulaire';
            $points[] = 'Prendre plus de temps pour lire les questions';
        } elseif ($score < 85) {
            $points[] = 'Améliorer la compréhension des questions complexes';
            $points[] = 'Travailler sur les expressions idiomatiques';
            $points[] = 'Pratiquer la vitesse de réponse';
        } else {
            $points[] = 'Maintenir votre niveau excellent';
            $points[] = 'Approfondir les subtilités de la langue';
            $points[] = 'Pratiquer avec des textes plus complexes';
        }

        // Ajouter des points spécifiques basés sur les réponses incorrectes
        $incorrectCount = $quizResult->getTotalQuestions() - $quizResult->getCorrectAnswers();
        if ($incorrectCount > 0) {
            $points[] = sprintf('Revoir %d questions où vous avez fait des erreurs', $incorrectCount);
        }

        return $points;
    }
    #[Route('/{id}/complete', name: 'app_user_cours_complete', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function completeCourse(
        Cours $course,
        UserProgressService $progressService
    ): JsonResponse {
        try {
            $user = $this->getUser();
            $language = $course->getNomMatiere();
            $level = $course->getNiveau();

            // 1. Vérifier que l'utilisateur existe
            if (!$user) {
                throw new \RuntimeException('Utilisateur non connecté');
            }

            // 2. Récupérer la progression existante ou créer
            $userProgress = $progressService->getProgressForLevel($language, $level);

            if (!$userProgress) {
                // Si pas de progression, initialiser d'abord
                $progressService->initializeUserProgress($language);
                $userProgress = $progressService->getProgressForLevel($language, $level);

                if (!$userProgress) {
                    throw new \RuntimeException('Impossible d\'initialiser la progression');
                }
            }

            // 3. Marquer le cours comme complété
            $progressService->markCourseAsCompleted($language, $level, $course->getId());

            // 4. Récupérer les statistiques mises à jour
            $courses = $this->coursRepository->findBy([
                'nomMatiere' => $language,
                'niveau' => $level
            ]);

            $totalCourses = count($courses);
            $completedCourses = $progressService->getCompletedCoursesCount($language, $level);
            $quizUnlocked = ($completedCourses >= $totalCourses && $totalCourses > 0);

            return $this->json([
                'success' => true,
                'message' => 'Cours marqué comme terminé avec succès',
                'course_id' => $course->getId(),
                'course_name' => $course->getNomMatiere(),
                'quiz_unlocked' => $quizUnlocked,
                'completed_courses' => $completedCourses,
                'total_courses' => $totalCourses,
                'progress_percentage' => 100
            ]);

        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    #[Route('/{id}/download', name: 'app_user_cours_download', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function download(Cours $course): Response
    {
        $filename = $course->getFichierPdf();

        if (!$filename) {
            $this->addFlash('error', 'Aucun fichier PDF disponible pour ce cours.');
            return $this->redirectToRoute('app_user_cours_index');
        }

        $filePath = $this->getParameter('kernel.project_dir') . '/public/uploads/cours/' . $filename;

        if (!file_exists($filePath)) {
            $this->addFlash('error', 'Le fichier PDF n\'existe pas.');
            return $this->redirectToRoute('app_user_cours_index');
        }

        return $this->file($filePath, $course->getNomMatiere() . '_' . $course->getNiveau() . '.pdf');
    }

    #[Route('/api/quiz/save', name: 'api_quiz_save', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function saveQuizResult(
        Request $request,
        UserProgressService $progressService
    ): JsonResponse {
        try {
            // Log pour débogage
            error_log('=== QUIZ SAVE REQUEST ===');

            $data = json_decode($request->getContent(), true);
            $user = $this->getUser();

            if (!$user) {
                return $this->json([
                    'success' => false,
                    'message' => 'Utilisateur non connecté'
                ], 401);
            }

            // Vérifier les données requises
            $requiredFields = ['language', 'niveau', 'score', 'correctAnswers', 'totalQuestions'];
            foreach ($requiredFields as $field) {
                if (!isset($data[$field])) {
                    return $this->json([
                        'success' => false,
                        'message' => "Champ manquant: $field"
                    ], 400);
                }
            }

            // 1. Sauvegarder dans QuizResult
            $quizResult = new QuizResult();
            $quizResult->setUser($user);
            $quizResult->setCourseLanguage($data['language']);
            $quizResult->setLevel($data['niveau']);
            $quizResult->setScore($data['score']);
            $quizResult->setCorrectAnswers($data['correctAnswers']);
            $quizResult->setTotalQuestions($data['totalQuestions']);
            $quizResult->setTimeSpent($data['timeSpent'] ?? 0);
            $quizResult->setAnswers($data['answers'] ?? []);
            $quizResult->setUserInterfaceLanguage($data['userInterfaceLanguage'] ?? 'fr');
            $quizResult->setQuestionData($data['quizQuestions'] ?? []);
            $quizResult->setPassed($data['score'] >= 70);
            $quizResult->setCompletedAt(new \DateTime());
            $quizResult->setCreatedAt(new \DateTime());

            $this->entityManager->persist($quizResult);

            // 2. Mettre à jour UserProgress si le quiz est réussi
            if ($data['score'] >= 70) {
                // Marquer le quiz comme réussi dans UserProgress
                $userProgress = $progressService->getProgressForLevel($data['language'], $data['niveau']);

                if ($userProgress) {
                    $userProgress->setQuizScore($data['score']);
                    $userProgress->setIsUnlocked(true);

                    // Débloquer le niveau suivant
                    $nextLevel = $this->getNextLevel($data['niveau']);
                    if ($nextLevel) {
                        $progressService->unlockLevel($data['language'], $nextLevel);
                    }
                } else {
                    // Si pas de progression, en créer une
                    $progressService->initializeUserProgress($data['language']);
                    $userProgress = $progressService->getProgressForLevel($data['language'], $data['niveau']);
                    if ($userProgress) {
                        $userProgress->setQuizScore($data['score']);
                        $userProgress->setIsUnlocked(true);
                    }
                }
            }

            $this->entityManager->flush();

            return $this->json([
                'success' => true,
                'message' => 'Résultats du quiz sauvegardés avec succès',
                'quizId' => $quizResult->getId(),
                'score' => $data['score'],
                'passed' => $data['score'] >= 70,
                'unlockedNextLevel' => ($data['score'] >= 70 && $this->getNextLevel($data['niveau']) !== null)
            ]);

        } catch (\Exception $e) {
            error_log('Erreur sauvegarde quiz: ' . $e->getMessage());

            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la sauvegarde: ' . $e->getMessage(),
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Méthode pour simuler le contenu PDF
     */
    private function simulatePdfContent(Cours $course): array
    {
        $language = $course->getNomMatiere();
        $level = $course->getNiveau();

        $sections = [];

        if ($level === 'débutant') {
            $sections = [
                ['id' => 1, 'title' => 'Introduction à ' . $language, 'content' => 'Bienvenue dans ce cours débutant...'],
                ['id' => 2, 'title' => 'Les bases de la grammaire', 'content' => 'Apprenez les règles fondamentales...'],
                ['id' => 3, 'title' => 'Vocabulaire essentiel', 'content' => 'Les mots les plus importants à connaître...'],
                ['id' => 4, 'title' => 'Conversations simples', 'content' => 'Mettez en pratique vos connaissances...'],
                ['id' => 5, 'title' => 'Exercices et révision', 'content' => 'Testez votre compréhension...']
            ];
        } elseif ($level === 'intermédiaire') {
            $sections = [
                ['id' => 1, 'title' => 'Grammaire avancée', 'content' => 'Approfondissez vos connaissances grammaticales...'],
                ['id' => 2, 'title' => 'Vocabulaire technique', 'content' => 'Élargissez votre vocabulaire...'],
                ['id' => 3, 'title' => 'Compréhension écrite', 'content' => 'Lisez et comprenez des textes complexes...'],
                ['id' => 4, 'title' => 'Expression écrite', 'content' => 'Apprenez à rédiger correctement...'],
                ['id' => 5, 'title' => 'Culture et traditions', 'content' => 'Découvrez la culture associée à la langue...']
            ];
        } else {
            $sections = [
                ['id' => 1, 'title' => 'Maîtrise grammaticale', 'content' => 'Perfectionnez votre usage de la grammaire...'],
                ['id' => 2, 'title' => 'Vocabulaire spécialisé', 'content' => 'Acquérez un vocabulaire pointu...'],
                ['id' => 3, 'title' => 'Analyse de textes complexes', 'content' => 'Étudiez des œuvres littéraires...'],
                ['id' => 4, 'title' => 'Expression orale avancée', 'content' => 'Développez votre fluidité à l\'oral...'],
                ['id' => 5, 'title' => 'Préparation aux certifications', 'content' => 'Préparez-vous aux examens officiels...']
            ];
        }

        return [
            'content' => 'Contenu simulé pour le cours ' . $language . ' niveau ' . $level,
            'sections' => $sections,
            'total_points' => count($sections) * 10
        ];
    }

    private function getNextLevel(string $currentLevel): ?string
    {
        $levels = ['débutant', 'intermédiaire', 'avancé'];
        $currentIndex = array_search($currentLevel, $levels);

        return ($currentIndex !== false && isset($levels[$currentIndex + 1]))
            ? $levels[$currentIndex + 1]
            : null;
    }

    #[Route('/api/progress-chart', name: 'api_user_progress_chart', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function getProgressChartData(
        Request $request
    ): JsonResponse {
        try {
            $user = $this->getUser();
            if (!$user) {
                return $this->json(['success' => false, 'message' => 'Utilisateur non connecté'], 401);
            }

            $period = $request->query->get('period', 'month');
            $data = $this->getRealProgressData($user, $period);

            return $this->json([
                'success' => true,
                'period' => $period,
                'data' => $data
            ]);

        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des données',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    private function getRealProgressData($user, string $period): array
    {
        $now = new \DateTime();

        switch ($period) {
            case 'week':
                return $this->getWeeklyProgress($user, $now);
            case 'month':
                return $this->getMonthlyProgress($user, $now);
            case 'year':
                return $this->getYearlyProgress($user, $now);
            default:
                return $this->getMonthlyProgress($user, $now);
        }
    }

    private function getWeeklyProgress($user, \DateTime $now): array
    {
        $weekStart = (clone $now)->modify('monday this week')->setTime(0, 0, 0);
        $labels = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];

        $coursesData = [];
        $quizzesData = [];
        $timeData = [];

        for ($i = 0; $i < 7; $i++) {
            $day = (clone $weekStart)->modify("+{$i} days");
            $dayStart = $day->format('Y-m-d 00:00:00');
            $dayEnd = $day->format('Y-m-d 23:59:59');

            // Cours complétés ce jour (en utilisant last_accessed du JSON)
            $userProgresses = $this->userProgressRepository->findBy(['user' => $user]);

            $dayCourses = 0;
            $dayQuizSuccess = 0;
            $dayTime = 0;

            foreach ($userProgresses as $progress) {
                $courseProgress = $progress->getCourseProgress();

                foreach ($courseProgress as $courseId => $courseData) {
                    // Vérifier si le cours a été complété ce jour
                    if (isset($courseData['progress_percentage']) && $courseData['progress_percentage'] >= 100) {
                        $completedAt = $courseData['completed_at'] ?? $courseData['last_accessed'] ?? null;
                        if ($completedAt) {
                            $completedDate = \DateTime::createFromFormat('Y-m-d H:i:s', $completedAt);
                            if ($completedDate && $completedDate->format('Y-m-d') === $day->format('Y-m-d')) {
                                $dayCourses++;
                            }
                        }
                    }

                    // Calculer le temps d'étude (basé sur la durée estimée du cours)
                    if (isset($courseData['last_accessed']) && $courseData['last_accessed']) {
                        $lastAccessed = \DateTime::createFromFormat('Y-m-d H:i:s', $courseData['last_accessed']);
                        if ($lastAccessed && $lastAccessed->format('Y-m-d') === $day->format('Y-m-d')) {
                            // Trouver le cours correspondant pour obtenir sa durée estimée
                            $course = $this->entityManager->getRepository(Cours::class)->find($courseId);
                            if ($course && $course->getDureeEstimee()) {
                                $dayTime += $course->getDureeEstimee() * 0.1; // 10% du temps estimé par accès
                            }
                        }
                    }
                }
            }

            // Quiz réussis ce jour
            $quizResults = $this->entityManager->getRepository(QuizResult::class)
                ->createQueryBuilder('qr')
                ->where('qr.user = :user')
                ->andWhere('qr.completedAt >= :start')
                ->andWhere('qr.completedAt <= :end')
                ->andWhere('qr.score >= 70')
                ->setParameter('user', $user)
                ->setParameter('start', $dayStart)
                ->setParameter('end', $dayEnd)
                ->getQuery()
                ->getResult();

            $dayQuizSuccess = count($quizResults);

            // Ajouter des données minimales pour éviter les valeurs nulles
            $coursesData[] = max($dayCourses, 1); // Minimum 1 pour voir quelque chose
            $quizzesData[] = max($dayQuizSuccess, 0);
            $timeData[] = max($dayTime, 5); // Minimum 5 minutes
        }

        return [
            'labels' => $labels,
            'courses' => $coursesData,
            'quizzes' => $quizzesData,
            'time' => $timeData
        ];
    }

    private function getMonthlyProgress($user, \DateTime $now): array
    {
        $monthStart = (clone $now)->modify('first day of this month')->setTime(0, 0, 0);
        $labels = ['Sem 1', 'Sem 2', 'Sem 3', 'Sem 4'];

        $coursesData = [];
        $quizzesData = [];
        $timeData = [];

        for ($week = 0; $week < 4; $week++) {
            $weekStart = (clone $monthStart)->modify("+{$week} weeks");
            $weekEnd = (clone $weekStart)->modify('+6 days')->setTime(23, 59, 59);

            // Récupérer les UserProgress de l'utilisateur
            $userProgresses = $this->userProgressRepository->findBy(['user' => $user]);

            $weekCourses = 0;
            $weekQuizSuccess = 0;
            $weekTime = 0;

            foreach ($userProgresses as $progress) {
                $courseProgress = $progress->getCourseProgress();

                foreach ($courseProgress as $courseId => $courseData) {
                    // Cours complétés cette semaine
                    if (isset($courseData['progress_percentage']) && $courseData['progress_percentage'] >= 100) {
                        $completedAt = $courseData['completed_at'] ?? $courseData['last_accessed'] ?? null;
                        if ($completedAt) {
                            $completedDate = \DateTime::createFromFormat('Y-m-d H:i:s', $completedAt);
                            if ($completedDate &&
                                $completedDate >= $weekStart &&
                                $completedDate <= $weekEnd) {
                                $weekCourses++;
                            }
                        }
                    }

                    // Temps d'étude cette semaine
                    if (isset($courseData['last_accessed']) && $courseData['last_accessed']) {
                        $lastAccessed = \DateTime::createFromFormat('Y-m-d H:i:s', $courseData['last_accessed']);
                        if ($lastAccessed &&
                            $lastAccessed >= $weekStart &&
                            $lastAccessed <= $weekEnd) {
                            $course = $this->entityManager->getRepository(Cours::class)->find($courseId);
                            if ($course && $course->getDureeEstimee()) {
                                $weekTime += $course->getDureeEstimee() * 0.1;
                            }
                        }
                    }
                }
            }

            // Quiz réussis cette semaine
            $quizResults = $this->entityManager->getRepository(QuizResult::class)
                ->createQueryBuilder('qr')
                ->where('qr.user = :user')
                ->andWhere('qr.completedAt >= :start')
                ->andWhere('qr.completedAt <= :end')
                ->andWhere('qr.score >= 70')
                ->setParameter('user', $user)
                ->setParameter('start', $weekStart->format('Y-m-d H:i:s'))
                ->setParameter('end', $weekEnd->format('Y-m-d H:i:s'))
                ->getQuery()
                ->getResult();

            $weekQuizSuccess = count($quizResults);

            // Ajouter des données minimales
            $coursesData[] = max($weekCourses, 1);
            $quizzesData[] = max($weekQuizSuccess, 0);
            $timeData[] = max($weekTime, 10);
        }

        return [
            'labels' => $labels,
            'courses' => $coursesData,
            'quizzes' => $quizzesData,
            'time' => $timeData
        ];
    }

    private function getYearlyProgress($user, \DateTime $now): array
    {
        $yearStart = (clone $now)->modify('first day of January this year')->setTime(0, 0, 0);
        $labels = ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Jun', 'Jul', 'Aoû', 'Sep', 'Oct', 'Nov', 'Déc'];

        $coursesData = [];
        $quizzesData = [];
        $timeData = [];

        for ($month = 0; $month < 12; $month++) {
            $monthStart = (clone $yearStart)->modify("+{$month} months");
            $monthEnd = (clone $monthStart)->modify('last day of this month')->setTime(23, 59, 59);

            // Récupérer tous les UserProgress de l'utilisateur
            $userProgresses = $this->userProgressRepository->findBy(['user' => $user]);

            $monthCourses = 0;
            $monthQuizSuccess = 0;
            $monthTime = 0;

            foreach ($userProgresses as $progress) {
                $courseProgress = $progress->getCourseProgress();

                foreach ($courseProgress as $courseId => $courseData) {
                    // Cours complétés ce mois
                    if (isset($courseData['progress_percentage']) && $courseData['progress_percentage'] >= 100) {
                        $completedAt = $courseData['completed_at'] ?? $courseData['last_accessed'] ?? null;
                        if ($completedAt) {
                            $completedDate = \DateTime::createFromFormat('Y-m-d H:i:s', $completedAt);
                            if ($completedDate &&
                                $completedDate->format('Y-m') === $monthStart->format('Y-m')) {
                                $monthCourses++;
                            }
                        }
                    }

                    // Temps d'étude ce mois
                    if (isset($courseData['last_accessed']) && $courseData['last_accessed']) {
                        $lastAccessed = \DateTime::createFromFormat('Y-m-d H:i:s', $courseData['last_accessed']);
                        if ($lastAccessed &&
                            $lastAccessed->format('Y-m') === $monthStart->format('Y-m')) {
                            $course = $this->entityManager->getRepository(Cours::class)->find($courseId);
                            if ($course && $course->getDureeEstimee()) {
                                $monthTime += $course->getDureeEstimee() * 0.1;
                            }
                        }
                    }
                }
            }

            // Quiz réussis ce mois
            $quizResults = $this->entityManager->getRepository(QuizResult::class)
                ->createQueryBuilder('qr')
                ->where('qr.user = :user')
                ->andWhere('MONTH(qr.completedAt) = :month')
                ->andWhere('YEAR(qr.completedAt) = :year')
                ->andWhere('qr.score >= 70')
                ->setParameter('user', $user)
                ->setParameter('month', $monthStart->format('n'))
                ->setParameter('year', $monthStart->format('Y'))
                ->getQuery()
                ->getResult();

            $monthQuizSuccess = count($quizResults);

            // Ajouter des données minimales
            $coursesData[] = max($monthCourses, 1);
            $quizzesData[] = max($monthQuizSuccess, 0);
            $timeData[] = max($monthTime, 20);
        }

        return [
            'labels' => $labels,
            'courses' => $coursesData,
            'quizzes' => $quizzesData,
            'time' => $timeData
        ];
    }

    // ============================================
    // MÉTHODES POUR LES NOTIFICATIONS (COURS)
    // ============================================

    #[Route('/notification/mark-read/{id}', name: 'app_cours_notification_mark_read', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function markNotificationAsReadCours(int $id): JsonResponse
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

    #[Route('/notification/mark-all-read', name: 'app_cours_notification_mark_all_read', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function markAllNotificationsAsReadCours(): JsonResponse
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

    #[Route('/notifications', name: 'app_cours_notifications_index', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function notificationsIndexCours(): Response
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

        // Récupérer la progression des langues (pour la sidebar)
        $userProgressAll = $this->userProgressRepository->findBy(['user' => $user]);
        $languageProgress = $this->calculateLanguageProgressWithLevel($userProgressAll, $user);

        // Récupérer le nombre de notifications non lues
        $unreadCount = $this->notificationRepository->count([
            'user' => $user,
            'isRead' => false
        ]);

        return $this->render('cours/notifications.html.twig', [
            'notifications' => $notifications,
            'unread_notifications_count' => $unreadCount,
            'languageProgress' => $languageProgress,
            'user' => $user,
        ]);
    }

    // MÉTHODE POUR RÉCUPÉRER LES STATISTIQUES DE L'UTILISATEUR
    #[Route('/api/user/stats', name: 'app_cours_api_user_stats', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function getUserStatsApiCours(UserProgressService $progressService): JsonResponse
    {
        $user = $this->getUser();

        if (!$user) {
            return $this->json(['error' => 'Non authentifié'], 401);
        }

        try {
            // Récupérer toutes les progressions de l'utilisateur
            $userProgresses = $this->userProgressRepository->findBy(['user' => $user]);

            // Statistiques de base
            $completedCourses = 0;
            $totalPoints = 0;
            $totalTimeMinutes = 0;
            $languagesStudied = [];

            foreach ($userProgresses as $progress) {
                // Cours complétés
                if ($progress->getProgressPercentage() >= 100) {
                    $completedCourses++;
                }

                // Points totaux
                $totalPoints += $progress->getTotalPoints() ?? 0;

                // Temps d'étude estimé
                $totalTimeMinutes += ($progress->getProgressPercentage() * 0.5);

                // Langues étudiées
                $language = $progress->getLanguage();
                if ($language && !in_array($language, $languagesStudied)) {
                    $languagesStudied[] = $language;
                }
            }

            // Statistiques des quiz
            $quizResults = $this->entityManager->getRepository(QuizResult::class)
                ->findBy(['user' => $user, 'passed' => true]);

            $completedQuizzes = count($quizResults);

            return $this->json([
                'success' => true,
                'stats' => [
                    'completed_courses' => $completedCourses,
                    'completed_quizzes' => $completedQuizzes,
                    'registered_languages' => count($languagesStudied),
                    'total_study_time_hours' => round($totalTimeMinutes / 60, 1),
                    'total_points' => $totalPoints,
                ]
            ]);

        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des statistiques',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // MÉTHODE POUR RÉCUPÉRER LES NOTIFICATIONS (API)
    #[Route('/api/notifications', name: 'app_cours_api_notifications', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function getNotificationsApiCours(): JsonResponse
    {
        $user = $this->getUser();

        if (!$user) {
            return $this->json(['error' => 'Non authentifié'], 401);
        }

        // Récupérer les notifications non lues
        $notifications = $this->notificationRepository->findBy(
            ['user' => $user, 'isRead' => false],
            ['createdAt' => 'DESC'],
            10
        );

        // Formatter les notifications pour l'API
        $formattedNotifications = array_map(function($notification) {
            return [
                'id' => $notification->getId(),
                'title' => $notification->getTitle(),
                'message' => $notification->getMessage(),
                'type' => $notification->getType(),
                'createdAt' => $notification->getCreatedAt()->format('Y-m-d H:i:s'),
                'isRead' => $notification->getIsRead(),
            ];
        }, $notifications);

        // Nombre de notifications non lues
        $unreadCount = count($notifications);

        return $this->json([
            'success' => true,
            'notifications' => $formattedNotifications,
            'unreadCount' => $unreadCount
        ]);
    }

    // ============================================
    // MÉTHODES POUR LA PROGRESSION DES LANGUES
    // ============================================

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
            if (!$language) {
                continue;
            }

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

            $progressPercentage = $progress->getProgressPercentage() ?? 0;
            $languages[$language]['progresses'][] = $progressPercentage;
            $languages[$language]['total']++;
            $languages[$language]['total_points'] += $progress->getTotalPoints() ?? 0;
            $languages[$language]['lessons_completed'] += $progress->getCompletedLessons() ?? 0;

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

            $level = $this->determineLevelCours((int)$average);

            $config = $languageConfig[$language] ?? [
                'name' => $language,
                'color' => $this->generateRandomColorCours(),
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

    private function generateRandomColorCours(): string
    {
        $colors = ['#8b5cf6', '#3b82f6', '#10b981', '#f59e0b', '#ec4899', '#ef4444', '#6366f1'];
        return $colors[array_rand($colors)];
    }

    private function determineLevelCours(int $percentage): string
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
    #[Route('/{language}/{niveau}/quiz', name: 'app_user_cours_level_quiz', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function quiz(
        string $language,
        string $niveau,
        Request $request,
        UserProgressRepository $userProgressRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $user = $this->getUser();

        // Vérifier si le formulaire a été soumis (résultats du quiz)
        if ($request->isMethod('POST')) {
            // Récupérer les données du formulaire
            $score = (float) $request->request->get('score', 0);
            $correctAnswers = (int) $request->request->get('correct_answers', 0);
            $totalQuestions = (int) $request->request->get('total_questions', 0);
            $timeSpent = (int) $request->request->get('time_spent', 0);

            // Décoder les données JSON
            $answersJson = $request->request->get('answers', '{}');
            $questionDataJson = $request->request->get('question_data', '[]');

            $answers = json_decode($answersJson, true) ?? [];
            $questionData = json_decode($questionDataJson, true) ?? [];

            // Récupérer ou créer la progression
            $userProgress = $this->getOrCreateUserProgress(
                $user,
                $language,
                $niveau,
                $userProgressRepository
            );

            // Mettre à jour les résultats du quiz
            $this->updateQuizResults(
                $userProgress,
                $score,
                $correctAnswers,
                $totalQuestions,
                $timeSpent,
                $entityManager
            );

            // Calculer le prochain niveau
            $nextLevel = $this->getNextLevel($niveau);

            // Vérifier si le prochain niveau doit être débloqué
            $nextLevelUnlocked = false;
            if ($score >= 70 && $nextLevel) {
                $nextLevelUnlocked = $this->unlockNextLevel(
                    $user,
                    $language,
                    $nextLevel,
                    $userProgressRepository,
                    $entityManager
                );
            }

            // Calculer les points gagnés
            $pointsEarned = $score >= 70 ? $correctAnswers * 10 : 0;

            // Préparer les données pour l'affichage
            $resultData = [
                'score' => $score,
                'correct_answers' => $correctAnswers,
                'total_questions' => $totalQuestions,
                'time_spent' => $timeSpent,
                'quiz_passed' => $score >= 70,
                'next_level' => $nextLevel,
                'next_level_unlocked' => $nextLevelUnlocked,
                'points_earned' => $pointsEarned,
                'total_points' => $userProgress->getTotalPoints(),
                'answers' => $answers,
                'questions' => $questionData,
                'language' => $language,
                'current_level' => $niveau
            ];

            // Afficher les résultats
            return $this->render('cours/quiz_results.html.twig', $resultData);
        }

        // Afficher le quiz
        return $this->render('cours/quiz.html.twig', [
            'language' => $language,
            'niveau' => $niveau,
            'user' => $user
        ]);
    }

    #[Route('/{language}/{niveau}/quiz/save-ajax', name: 'app_quiz_save_ajax', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function saveQuizAjax(
        Request $request,
        string $language,
        string $niveau,
        UserProgressRepository $userProgressRepository,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        $user = $this->getUser();

        if (!$user) {
            return $this->json([
                'success' => false,
                'message' => 'Utilisateur non authentifié'
            ], 401);
        }

        // Récupérer les données JSON
        $data = json_decode($request->getContent(), true);

        if (!$data || !isset($data['score'])) {
            return $this->json([
                'success' => false,
                'message' => 'Données invalides'
            ], 400);
        }

        $score = (float) $data['score'];
        $correctAnswers = (int) ($data['correctAnswers'] ?? 0);
        $totalQuestions = (int) ($data['totalQuestions'] ?? 0);
        $timeSpent = (int) ($data['timeSpent'] ?? 0);

        // Récupérer ou créer la progression
        $userProgress = $this->getOrCreateUserProgress(
            $user,
            $language,
            $niveau,
            $userProgressRepository
        );

        // Mettre à jour les résultats du quiz
        $this->updateQuizResults(
            $userProgress,
            $score,
            $correctAnswers,
            $totalQuestions,
            $timeSpent,
            $entityManager
        );

        // Calculer le prochain niveau
        $nextLevel = $this->getNextLevel($niveau);

        // Vérifier si le prochain niveau doit être débloqué
        $nextLevelUnlocked = false;
        if ($score >= 70 && $nextLevel) {
            $nextLevelUnlocked = $this->unlockNextLevel(
                $user,
                $language,
                $nextLevel,
                $userProgressRepository,
                $entityManager
            );
        }

        // Calculer les statistiques
        $quizPassed = $score >= 70;
        $pointsEarned = $quizPassed ? $correctAnswers * 10 : 0;

        // Récupérer les résultats du quiz
        $quizResults = $this->getQuizResults($userProgress);

        return $this->json([
            'success' => true,
            'data' => [
                'quizResults' => $quizResults,
                'nextLevel' => $nextLevel,
                'nextLevelUnlocked' => $nextLevelUnlocked,
                'pointsEarned' => $pointsEarned,
                'totalPoints' => $userProgress->getTotalPoints(),
                'quizPassed' => $quizPassed,
                'score' => $score,
                'correctAnswers' => $correctAnswers,
                'totalQuestions' => $totalQuestions,
                'timeSpent' => $timeSpent
            ]
        ]);
    }

    #[Route('/{language}/{niveau}/quiz/results', name: 'app_quiz_results', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function getQuizResultsPage(
        string $language,
        string $niveau,
        UserProgressRepository $userProgressRepository
    ): Response {
        $user = $this->getUser();

        $userProgress = $userProgressRepository->findOneBy([
            'user' => $user,
            'language' => $language,
            'level' => $niveau
        ]);

        if (!$userProgress) {
            throw $this->createNotFoundException('Aucun résultat de quiz trouvé');
        }

        $quizResults = $this->getQuizResults($userProgress);
        $nextLevel = $this->getNextLevel($niveau);

        return $this->render('cours/quiz_results_page.html.twig', [
            'quiz_results' => $quizResults,
            'language' => $language,
            'current_level' => $niveau,
            'next_level' => $nextLevel,
            'user_progress' => $userProgress
        ]);
    }

    #[Route('/{language}/{niveau}/quiz/retry', name: 'app_quiz_retry', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function retryQuiz(
        string $language,
        string $niveau,
        UserProgressRepository $userProgressRepository,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        $user = $this->getUser();

        // Récupérer la progression
        $userProgress = $userProgressRepository->findOneBy([
            'user' => $user,
            'language' => $language,
            'level' => $niveau
        ]);

        if (!$userProgress) {
            return $this->json([
                'success' => false,
                'message' => 'Progression non trouvée'
            ], 404);
        }

        // Réinitialiser les résultats du quiz
        $userProgress->setQuizScore(null);
        $userProgress->setQuizCorrectAnswers(null);
        $userProgress->setQuizTotalQuestions(null);
        $userProgress->setQuizTimeSpent(null);
        $userProgress->setQuizPassed(null);
        $userProgress->setQuizCompletedAt(null);

        $entityManager->flush();

        return $this->json([
            'success' => true,
            'message' => 'Quiz réinitialisé avec succès',
            'redirect_url' => $this->generateUrl('app_user_cours_level_quiz', [
                'language' => $language,
                'niveau' => $niveau
            ])
        ]);
    }

    #[Route('/{language}/{niveau}/quiz/progress', name: 'app_quiz_progress', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function getQuizProgress(
        string $language,
        string $niveau,
        UserProgressRepository $userProgressRepository
    ): JsonResponse {
        $user = $this->getUser();

        $userProgress = $userProgressRepository->findOneBy([
            'user' => $user,
            'language' => $language,
            'level' => $niveau
        ]);

        if (!$userProgress) {
            return $this->json([
                'success' => false,
                'message' => 'Aucune progression trouvée',
                'data' => [
                    'has_quiz_results' => false,
                    'score' => 0,
                    'quiz_passed' => false,
                    'is_unlocked' => false
                ]
            ]);
        }

        $quizResults = $this->getQuizResults($userProgress);

        return $this->json([
            'success' => true,
            'data' => [
                'has_quiz_results' => $userProgress->getQuizScore() !== null,
                'score' => $userProgress->getQuizScore() ?? 0,
                'quiz_passed' => $userProgress->isQuizPassed() ?? false,
                'is_unlocked' => $userProgress->isUnlocked(),
                'quiz_completed_at' => $userProgress->getQuizCompletedAt()?->format('Y-m-d H:i:s'),
                'correct_answers' => $userProgress->getQuizCorrectAnswers() ?? 0,
                'total_questions' => $userProgress->getQuizTotalQuestions() ?? 0,
                'time_spent' => $userProgress->getQuizTimeSpent() ?? 0,
                'results' => $quizResults
            ]
        ]);
    }

    // ==================== MÉTHODES PRIVÉES ====================

    /**
     * Récupère ou crée une progression utilisateur
     */
    private function getOrCreateUserProgress(
        $user,
        string $language,
        string $niveau,
        UserProgressRepository $repository
    ): UserProgress {
        $userProgress = $repository->findOneBy([
            'user' => $user,
            'language' => $language,
            'level' => $niveau
        ]);

        if (!$userProgress) {
            $userProgress = new UserProgress();
            $userProgress->setUser($user)
                ->setLanguage($language)
                ->setLevel($niveau)
                ->setIsUnlocked(false);
        }

        return $userProgress;
    }

    /**
     * Met à jour les résultats du quiz
     */
    private function updateQuizResults(
        UserProgress $userProgress,
        float $score,
        int $correctAnswers,
        int $totalQuestions,
        int $timeSpent,
        EntityManagerInterface $entityManager
    ): void {
        $userProgress->setQuizScore($score);
        $userProgress->setQuizCorrectAnswers($correctAnswers);
        $userProgress->setQuizTotalQuestions($totalQuestions);
        $userProgress->setQuizTimeSpent($timeSpent);

        $quizPassed = $score >= 70;
        $userProgress->setQuizPassed($quizPassed);

        if ($quizPassed) {
            $userProgress->setQuizCompletedAt(new \DateTimeImmutable());

            // Débloquer le niveau si le quiz est réussi
            if (!$userProgress->isUnlocked()) {
                $userProgress->setIsUnlocked(true);
            }

            // Ajouter des points
            $pointsEarned = $correctAnswers * 10;
            $userProgress->setTotalPoints($userProgress->getTotalPoints() + $pointsEarned);
        }

        $entityManager->persist($userProgress);
        $entityManager->flush();
    }

    /**
     * Débloque le niveau suivant
     */
    private function unlockNextLevel(
        $user,
        string $language,
        string $nextLevel,
        UserProgressRepository $repository,
        EntityManagerInterface $entityManager
    ): bool {
        // Vérifier si le niveau suivant existe déjà
        $nextLevelProgress = $repository->findOneBy([
            'user' => $user,
            'language' => $language,
            'level' => $nextLevel
        ]);

        if (!$nextLevelProgress) {
            // Créer le niveau suivant
            $nextLevelProgress = new UserProgress();
            $nextLevelProgress->setUser($user)
                ->setLanguage($language)
                ->setLevel($nextLevel)
                ->setIsUnlocked(true);

            $entityManager->persist($nextLevelProgress);
            $entityManager->flush();

            return true;
        }

        // Si le niveau existe déjà, s'assurer qu'il est débloqué
        if (!$nextLevelProgress->isUnlocked()) {
            $nextLevelProgress->setIsUnlocked(true);
            $entityManager->flush();

            return true;
        }

        return false;
    }

    /**
     * Récupère le niveau suivant
     */

    /**
     * Récupère les résultats du quiz formatés
     */
    private function getQuizResults(UserProgress $userProgress): array
    {
        return [
            'score' => $userProgress->getQuizScore() ?? 0,
            'passed' => $userProgress->isQuizPassed() ?? false,
            'correct_answers' => $userProgress->getQuizCorrectAnswers() ?? 0,
            'total_questions' => $userProgress->getQuizTotalQuestions() ?? 0,
            'time_spent' => $userProgress->getQuizTimeSpent() ?? 0,
            'completed_at' => $userProgress->getQuizCompletedAt()?->format('Y-m-d H:i:s'),
            'unlocked' => $userProgress->isUnlocked(),
            'unlocked_at' => $userProgress->getUnlockedAt()?->format('Y-m-d H:i:s'),
            'total_points' => $userProgress->getTotalPoints(),
            'progress_percentage' => $userProgress->getProgressPercentage(),
            'completed_lessons' => $userProgress->getCompletedLessons()
        ];
    }

    /**
     * Calcule les points gagnés dans le quiz
     */
    private function calculateQuizPoints(UserProgress $userProgress): int
    {
        if (!$userProgress->isQuizPassed()) {
            return 0;
        }

        // Points de base
        $basePoints = 100;

        // Bonus pour le score
        $score = $userProgress->getQuizScore() ?? 0;
        $scoreBonus = $score >= 90 ? 50 : ($score >= 80 ? 25 : 0);

        // Bonus pour la rapidité (si moins de 15 minutes)
        $timeSpent = $userProgress->getQuizTimeSpent() ?? 0;
        $timeBonus = $timeSpent > 0 && $timeSpent < 900 ? 25 : 0;

        // Bonus pour les réponses consécutives correctes
        $correctAnswers = $userProgress->getQuizCorrectAnswers() ?? 0;
        $streakBonus = $correctAnswers >= 15 ? 25 : 0;

        return $basePoints + $scoreBonus + $timeBonus + $streakBonus;
    }

    /**
     * Vérifie si l'utilisateur peut passer le quiz
     */
    #[Route('/{language}/{niveau}/quiz/check', name: 'app_quiz_check', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function checkQuizAccess(
        string $language,
        string $niveau,
        UserProgressRepository $userProgressRepository
    ): JsonResponse {
        $user = $this->getUser();

        // Récupérer la progression du niveau actuel
        $currentProgress = $userProgressRepository->findOneBy([
            'user' => $user,
            'language' => $language,
            'level' => $niveau
        ]);

        // Vérifier si le niveau est débloqué
        if (!$currentProgress || !$currentProgress->isUnlocked()) {
            return $this->json([
                'success' => false,
                'message' => 'Ce niveau n\'est pas débloqué',
                'can_access' => false
            ]);
        }

        // Vérifier si le quiz a déjà été passé
        if ($currentProgress->isQuizPassed()) {
            return $this->json([
                'success' => true,
                'message' => 'Quiz déjà réussi',
                'can_access' => true,
                'already_passed' => true,
                'score' => $currentProgress->getQuizScore(),
                'next_level' => $this->getNextLevel($niveau)
            ]);
        }

        return $this->json([
            'success' => true,
            'message' => 'Accès autorisé',
            'can_access' => true,
            'already_passed' => false
        ]);
    }

}