<?php
// src/Controller/CoursController.php

namespace App\Controller;

use App\Entity\Cours;
use App\Entity\Notification; // AJOUTÉ
use App\Entity\User; // AJOUTÉ
use App\Form\CoursType;
use App\Repository\CoursRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Component\HttpFoundation\File\Exception\FileException;

#[Route('/cours')]
class CoursController extends AbstractController
{
    #[Route('/', name: 'app_cours_index', methods: ['GET'])]
    public function index(CoursRepository $coursRepository): Response
    {
        $coursGrouped = $coursRepository->findAllGroupedByMatiere();

        return $this->render('admin/coursAdmin.html.twig', [
            'coursGrouped' => $coursGrouped,
        ]);
    }

    #[Route('/new', name: 'app_cours_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response
    {
        $cour = new Cours();
        $form = $this->createForm(CoursType::class, $cour);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Gestion manuelle de l'upload du fichier PDF du cours
            $pdfFile = $form->get('pdfFile')->getData();

            if ($pdfFile) {
                $coursFilename = $this->uploadFile($pdfFile, $slugger, 'cours');
                if ($coursFilename) {
                    $cour->setFichierPdf($coursFilename);
                }
            }

            // Gestion manuelle de l'upload du fichier PDF du quiz
            $quizPdfFile = $request->files->get('quiz_pdf_file');

            if ($quizPdfFile) {
                $quizFilename = $this->uploadFile($quizPdfFile, $slugger, 'quiz');
                if ($quizFilename) {
                    $cour->setQuiz($quizFilename);
                }
            }

            $entityManager->persist($cour);
            $entityManager->flush();

            // ================================================
            // AJOUT DES NOTIFICATIONS POUR TOUS LES UTILISATEURS
            // ================================================
            $userRepository = $entityManager->getRepository(User::class);
            $users = $userRepository->findAll();

            foreach ($users as $user) {
                $notification = new Notification();
                $notification->setUser($user);
                $notification->setTitle('🎉 Nouveau cours disponible !');
                $notification->setMessage(sprintf(
                    'Un nouveau cours de %s a été ajouté : %s',
                    $cour->getNomMatiere(),
                    $cour->getNomRessource()
                ));
                $notification->setType('new_course');
                $notification->setLink('/cours/' . $cour->getId());
                $notification->setIcon('fas fa-book');
                $notification->setIsRead(false);
                $notification->setCreatedAt(new \DateTimeImmutable());

                $entityManager->persist($notification);
            }

            $entityManager->flush();
            // ================================================

            $this->addFlash('success', 'Le cours a été créé avec succès et notifié à tous les utilisateurs.');

            return $this->redirectToRoute('app_cours_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/new.html.twig', [
            'cour' => $cour,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_cours_show', methods: ['GET'])]
    public function show(Cours $cour): Response
    {
        return $this->render('admin/show.html.twig', [
            'cour' => $cour,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_cours_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Cours $cour, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response
    {
        $form = $this->createForm(CoursType::class, $cour);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Gestion manuelle de l'upload du fichier PDF
            $pdfFile = $form->get('pdfFile')->getData();

            if ($pdfFile) {
                // Supprimer l'ancien fichier s'il existe
                $oldFilename = $cour->getFichierPdf();
                if ($oldFilename) {
                    $oldFilePath = $this->getParameter('cours_directory').'/'.$oldFilename;
                    if (file_exists($oldFilePath)) {
                        unlink($oldFilePath);
                    }
                }

                $coursFilename = $this->uploadFile($pdfFile, $slugger, 'cours');
                if ($coursFilename) {
                    $cour->setFichierPdf($coursFilename);
                }
            }

            // Gestion manuelle de l'upload du fichier PDF du quiz
            $quizPdfFile = $request->files->get('quiz_pdf_file');

            if ($quizPdfFile) {
                // Supprimer l'ancien fichier quiz s'il existe
                $oldQuizFilename = $cour->getQuiz();
                if ($oldQuizFilename && filter_var($oldQuizFilename, FILTER_VALIDATE_URL) === false) {
                    $oldQuizFilePath = $this->getParameter('cours_directory').'/'.$oldQuizFilename;
                    if (file_exists($oldQuizFilePath)) {
                        unlink($oldQuizFilePath);
                    }
                }

                $quizFilename = $this->uploadFile($quizPdfFile, $slugger, 'quiz');
                if ($quizFilename) {
                    $cour->setQuiz($quizFilename);
                }
            }

            $entityManager->flush();

            $this->addFlash('success', 'Le cours a été modifié avec succès.');

            return $this->redirectToRoute('app_cours_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/coursEdit.html.twig', [
            'cour' => $cour,
            'form' => $form,
        ]);
    }

    // CORRECTION : Changer le chemin de la route DELETE pour éviter le conflit
    #[Route('/{id}/delete', name: 'app_cours_delete', methods: ['POST', 'DELETE'])]
    public function delete(Request $request, Cours $cour, EntityManagerInterface $entityManager): Response
    {
        // Vérifier le token CSRF pour POST ou accepter DELETE directement
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('delete'.$cour->getId(), $request->request->get('_token'))) {
                $this->addFlash('error', 'Token CSRF invalide.');
                return $this->redirectToRoute('app_cours_index');
            }
        }

        // Supprimer manuellement le fichier PDF associé s'il existe
        $filename = $cour->getFichierPdf();
        if ($filename) {
            $filePath = $this->getParameter('cours_directory').'/'.$filename;
            if (file_exists($filePath)) {
                unlink($filePath);
            }
        }

        // Supprimer manuellement le fichier quiz associé s'il existe (s'il s'agit d'un fichier, pas d'une URL)
        $quizFilename = $cour->getQuiz();
        if ($quizFilename && filter_var($quizFilename, FILTER_VALIDATE_URL) === false) {
            $quizFilePath = $this->getParameter('cours_directory').'/'.$quizFilename;
            if (file_exists($quizFilePath)) {
                unlink($quizFilePath);
            }
        }

        $entityManager->remove($cour);
        $entityManager->flush();

        $this->addFlash('success', 'Le cours a été supprimé avec succès.');

        return $this->redirectToRoute('app_cours_index', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/matiere/{matiere}', name: 'app_cours_by_matiere', methods: ['GET'])]
    public function byMatiere(string $matiere, CoursRepository $coursRepository): Response
    {
        $cours = $coursRepository->findBy(['nomMatiere' => $matiere]);

        return $this->render('cours/by_matiere.html.twig', [
            'matiere' => $matiere,
            'cours' => $cours,
        ]);
    }

    #[Route('/{id}/download', name: 'app_cours_download', methods: ['GET'])]
    public function download(Cours $cour): Response
    {
        $filename = $cour->getFichierPdf();

        if (!$filename) {
            $this->addFlash('error', 'Aucun fichier PDF disponible pour ce cours.');
            return $this->redirectToRoute('app_cours_index');
        }

        $filePath = $this->getParameter('cours_directory') . '/' . $filename;

        if (!file_exists($filePath)) {
            $this->addFlash('error', 'Le fichier PDF n\'existe pas.');
            return $this->redirectToRoute('app_cours_index');
        }

        return $this->file($filePath, $cour->getNomRessource() . '.pdf');
    }

    #[Route('/admin/list', name: 'app_cours_admin_list', methods: ['GET'])]
    public function adminList(CoursRepository $coursRepository): Response
    {
        $coursGrouped = $coursRepository->findAllGroupedByMatiere();

        return $this->render('admin/coursAdmin.html.twig', [
            'coursGrouped' => $coursGrouped,
        ]);
    }

    private function uploadFile($file, SluggerInterface $slugger, string $type): ?string
    {
        if ($file) {
            $originalFilename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $safeFilename = $slugger->slug($originalFilename);
            $newFilename = $safeFilename.'-'.uniqid().'.'.$file->guessExtension();

            try {
                $file->move(
                    $this->getParameter('cours_directory'),
                    $newFilename
                );
                return $newFilename;
            } catch (FileException $e) {
                $this->addFlash('error', "Erreur lors de l'upload du fichier {$type} PDF.");
                return null;
            }
        }

        return null;
    }
}