<?php

namespace App\Controller;

use App\Entity\Profile;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

class ProfileController extends AbstractController
{
    #[Route('/profile', name: 'app_profile', methods: ['GET', 'POST'])]
    public function profile(
        Request $request,
        EntityManagerInterface $em,
        SluggerInterface $slugger
    ): Response {
        $user = $this->getUser();

        if (!$user) {
            $this->addFlash('error', 'Vous devez être connecté pour accéder à votre profil.');
            return $this->redirectToRoute('app_login');
        }

        // Récupérer ou créer le profil
        $profile = $em->getRepository(Profile::class)->findOneBy(['user' => $user]);

        if (!$profile) {
            $profile = new Profile();
            $profile->setUser($user);
            $profile->setEmail($user->getEmail());
            $em->persist($profile);
            $em->flush();
        }

        // Gestion de la soumission du formulaire
        if ($request->isMethod('POST')) {
            return $this->handleFormSubmission($request, $em, $slugger, $profile, $user);
        }

        // Affichage du formulaire (GET)
        return $this->renderProfileForm($profile, $user);
    }

    private function handleFormSubmission(
        Request $request,
        EntityManagerInterface $em,
        SluggerInterface $slugger,
        Profile $profile,
        User $user
    ): Response {
        // Récupération des données du formulaire
        $nom = trim($request->request->get('nom', ''));
        $prenom = trim($request->request->get('prenom', ''));
        $age = $request->request->get('age');
        $nationalite = trim($request->request->get('nationalite', ''));
        $telephone = trim($request->request->get('telephone', ''));
        $adresse = trim($request->request->get('adresse', ''));
        $email = trim($request->request->get('email', ''));
        $langueMaternelle = trim($request->request->get('langueMaternelle', ''));
        $bio = trim($request->request->get('bio', ''));
        $photoFile = $request->files->get('photoFile');

        // NOUVEAU : Récupération des champs de langue
        $languesAApprendre = trim($request->request->get('languesAApprendre', ''));
        $niveauLangues = trim($request->request->get('niveauLangues', ''));

        // Validation des champs obligatoires
        if (empty($nom) || empty($prenom) || empty($nationalite) || empty($telephone) || empty($email) || empty($langueMaternelle)) {
            $this->addFlash('error', 'Veuillez remplir tous les champs obligatoires (*).');
            return $this->redirectToRoute('app_profile');
        }

        // Validation email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->addFlash('error', 'Veuillez entrer une adresse email valide.');
            return $this->redirectToRoute('app_profile');
        }

        // Validation âge
        if ($age && ($age < 1 || $age > 120)) {
            $this->addFlash('error', 'L\'âge doit être compris entre 1 et 120 ans.');
            return $this->redirectToRoute('app_profile');
        }

        // Validation téléphone
        $cleanPhone = preg_replace('/[^0-9+]/', '', $telephone);
        if (strlen($cleanPhone) < 8) {
            $this->addFlash('error', 'Le numéro de téléphone doit contenir au moins 8 chiffres.');
            return $this->redirectToRoute('app_profile');
        }

        // Gestion de l'upload de photo
        if ($photoFile && $photoFile->getError() === UPLOAD_ERR_OK) {
            try {
                $newFilename = $this->handlePhotoUpload($photoFile, $slugger, $profile);
                if ($newFilename) {
                    $profile->setPhoto($newFilename);
                }
            } catch (\Exception $e) {
                $this->addFlash('error', 'Erreur lors de l\'upload de l\'image: ' . $e->getMessage());
                return $this->redirectToRoute('app_profile');
            }
        }

        // Mise à jour des données du profil
        $profile->setNom($nom);
        $profile->setPrenom($prenom);
        $profile->setAge($age ? (int)$age : null);
        $profile->setNationalite($nationalite);
        $profile->setTelephone($cleanPhone);
        $profile->setAdresse($adresse ?: null);
        $profile->setEmail($email);
        $profile->setLangueMaternelle($langueMaternelle);
        $profile->setBio($bio ?: null);

        // NOUVEAU : Mise à jour des champs de langue
        $profile->setLanguesAApprendre($languesAApprendre ?: null);
        $profile->setNiveauLangues($niveauLangues ?: null);

        $profile->setUpdatedAt(new \DateTimeImmutable());

        // Mise à jour de l'email de l'utilisateur si modifié
        if ($email !== $user->getEmail()) {
            $user->setEmail($email);
            $em->persist($user);
        }

        try {
            $em->persist($profile);
            $em->flush();

            $this->addFlash('success', 'Profil mis à jour avec succès !');

        } catch (\Exception $e) {
            $this->addFlash('error', 'Une erreur est survenue lors de la mise à jour du profil: ' . $e->getMessage());
        }

        return $this->redirectToRoute('app_profile');
    }

    private function handlePhotoUpload($photoFile, SluggerInterface $slugger, Profile $profile): ?string
    {
        // Vérification du type de fichier
        $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/bmp'];
        if (!in_array($photoFile->getMimeType(), $allowedMimeTypes)) {
            throw new \Exception('Le format de l\'image n\'est pas supporté. Formats acceptés: JPG, PNG, GIF, WebP, BMP.');
        }

        // Vérification de la taille (5MB max)
        if ($photoFile->getSize() > 5 * 1024 * 1024) {
            throw new \Exception('L\'image est trop volumineuse. Taille maximale: 5MB.');
        }

        // Génération d'un nom de fichier unique
        $originalFilename = pathinfo($photoFile->getClientOriginalName(), PATHINFO_FILENAME);
        $safeFilename = $slugger->slug($originalFilename);
        $newFilename = $safeFilename . '-' . uniqid() . '.' . $photoFile->guessExtension();

        // Déplacement du fichier
        $profilesDirectory = $this->getParameter('profiles_directory');

        // Créer le répertoire s'il n'existe pas
        if (!is_dir($profilesDirectory)) {
            mkdir($profilesDirectory, 0755, true);
        }

        $photoFile->move($profilesDirectory, $newFilename);

        // Suppression de l'ancienne photo si elle existe
        if ($profile->getPhoto()) {
            $oldPhotoPath = $profilesDirectory . '/' . $profile->getPhoto();
            if (file_exists($oldPhotoPath)) {
                unlink($oldPhotoPath);
            }
        }

        return $newFilename;
    }

    private function renderProfileForm(Profile $profile, User $user): Response
    {
        $profileData = [
            'nom' => $profile->getNom(),
            'prenom' => $profile->getPrenom(),
            'age' => $profile->getAge(),
            'nationalite' => $profile->getNationalite(),
            'telephone' => $profile->getTelephone(),
            'adresse' => $profile->getAdresse(),
            'email' => $profile->getEmail() ?: $user->getEmail(),
            'langueMaternelle' => $profile->getLangueMaternelle(),
            'bio' => $profile->getBio(),
            'photo' => $profile->getPhoto(),

            // NOUVEAU : Passage des données pour le pré-remplissage du formulaire Twig
            'languesAApprendre' => $profile->getLanguesAApprendre(),
            'niveauLangues' => $profile->getNiveauLangues(),
        ];

        return $this->render('user/profile.html.twig', [
            'profile' => $profileData,
            'user' => $user,
        ]);
    }

    #[Route('/profile/delete-photo', name: 'app_profile_delete_photo', methods: ['POST'])]
    public function deletePhoto(EntityManagerInterface $em): JsonResponse
    {
        $user = $this->getUser();

        if (!$user) {
            return new JsonResponse(['success' => false, 'message' => 'Utilisateur non connecté']);
        }

        $profile = $em->getRepository(Profile::class)->findOneBy(['user' => $user]);

        if (!$profile) {
            return new JsonResponse(['success' => false, 'message' => 'Profil non trouvé']);
        }

        try {
            // Suppression du fichier photo
            if ($profile->getPhoto()) {
                $photoPath = $this->getParameter('profiles_directory') . '/' . $profile->getPhoto();
                if (file_exists($photoPath)) {
                    unlink($photoPath);
                }
            }

            // Mise à jour du profil
            $profile->setPhoto(null);
            $profile->setUpdatedAt(new \DateTimeImmutable());

            $em->flush();

            return new JsonResponse([
                'success' => true,
                'message' => 'Photo supprimée avec succès'
            ]);

        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors de la suppression de la photo: ' . $e->getMessage()
            ]);
        }
    }
}