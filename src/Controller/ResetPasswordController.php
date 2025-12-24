<?php
namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;

class ResetPasswordController extends AbstractController
{
    #[Route('/reset_password', name: 'app_reset_password')]
    public function resetPassword(
        Request $request,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $hasher,
        MailerInterface $mailer
    ): Response {
        $session = $request->getSession();

        // Étape 1 : envoyer le code de vérification
        if ($request->isMethod('POST') && $request->request->has('email') && !$request->request->has('code')) {
            $email = $request->request->get('email');
            $user = $em->getRepository(User::class)->findOneBy(['email' => $email]);

            if (!$user) {
                return new JsonResponse(['success' => false]);
            }

            // Générer un code aléatoire à 6 chiffres
            $code = random_int(100000, 999999);
            $session->set('reset_code', $code);
            $session->set('reset_email', $email);

            // Envoyer le code par email
            $emailMessage = (new Email())
                ->from('nouhakhuildi5@gmail.com')
                ->to($email)
                ->subject('Code de vérification pour réinitialisation')
                ->text("Votre code de vérification pour réinitialiser votre mot de passe est : $code");

            $mailer->send($emailMessage);

            return new JsonResponse(['success' => true]);
        }

        // Étape 2 : soumettre le code + nouveau mot de passe
        if ($request->isMethod('POST') && $request->request->has('code')) {
            $codeInput = $request->request->get('code');
            $newPassword = $request->request->get('new_password');
            $email = $session->get('reset_email');

            if (!$email || $session->get('reset_code') != $codeInput) {
                $this->addFlash('error', 'Code invalide ou email non trouvé.');
                return $this->redirectToRoute('app_reset_password');
            }

            $user = $em->getRepository(User::class)->findOneBy(['email' => $email]);

            if (!$user) {
                $this->addFlash('error', 'Utilisateur introuvable.');
                return $this->redirectToRoute('app_reset_password');
            }

            // Validation mot de passe
            if (empty($newPassword) || strlen($newPassword) < 6) {
                $this->addFlash('error', 'Mot de passe invalide (6 caractères minimum).');
                return $this->redirectToRoute('app_reset_password');
            }

            // Mise à jour du mot de passe
            $user->setPassword($hasher->hashPassword($user, $newPassword));
            $em->flush();

            // Supprimer le code et email en session
            $session->remove('reset_code');
            $session->remove('reset_email');

            $this->addFlash('success', 'Mot de passe réinitialisé avec succès ! Vous pouvez vous connecter.');
        }

        return $this->render('security/reset_password.html.twig');
    }
}
