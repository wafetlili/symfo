<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;

class RegisterController extends AbstractController
{
    #[Route('/register', name: 'app_register')]
    public function register(
        Request $request,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $passwordHasher,
        UserRepository $userRepository
    ): Response {
        if ($request->isMethod('POST')) {
            $email = trim($request->request->get('email'));
            $username = trim($request->request->get('username'));
            $password = $request->request->get('password');
            $confirmPassword = $request->request->get('confirm_password');

            // Vérifications de base
            if (!$email || !$username || !$password || !$confirmPassword) {
                $this->addFlash('error', 'Veuillez remplir tous les champs obligatoires.');
                return $this->redirectToRoute('app_register');
            }

            // Email unique
            if ($userRepository->findOneBy(['email' => $email])) {
                $this->addFlash('error', 'Cette adresse email est déjà utilisée.');
                return $this->redirectToRoute('app_register');
            }

            // Nom d’utilisateur unique
            if ($userRepository->findOneBy(['username' => $username])) {
                $this->addFlash('error', 'Ce nom d’utilisateur est déjà utilisé.');
                return $this->redirectToRoute('app_register');
            }

            // Mot de passe sécurisé
            if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W]).{8,}$/', $password)) {
                $this->addFlash('error', 'Le mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule, un chiffre et un caractère spécial.');
                return $this->redirectToRoute('app_register');
            }

            // Vérification confirm_password
            if ($password !== $confirmPassword) {
                $this->addFlash('error', 'Les mots de passe ne correspondent pas.');
                return $this->redirectToRoute('app_register');
            }

            // Création de l'utilisateur
            $user = new User();
            $user->setEmail($email);
            $user->setUsername($username);

            // Définir le mot de passe hashé
            $hashedPassword = $passwordHasher->hashPassword($user, $password);
            $user->setPassword($hashedPassword);

            // Définir le rôle par défaut
            $user->setRoles(['ROLE_USER']);

            $em->persist($user);
            $em->flush();

            $this->addFlash('success', 'Utilisateur enregistré avec succès !');
        }

        return $this->render('security/register.html.twig');
    }

    #[Route('/register/check-email', name: 'app_check_email')]
    public function checkEmail(Request $request, UserRepository $userRepository): Response
    {
        $email = $request->query->get('email');
        $exists = $userRepository->findOneBy(['email' => $email]) ? true : false;
        return $this->json(['exists' => $exists]);
    }

    #[Route('/register/check-username', name: 'app_check_username')]
    public function checkUsername(Request $request, UserRepository $userRepository): Response
    {
        $username = $request->query->get('username');
        $exists = $userRepository->findOneBy(['username' => $username]) ? true : false;
        return $this->json(['exists' => $exists]);
    }
}
