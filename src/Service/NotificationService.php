<?php

// src/Service/NotificationService.php

namespace App\Service;

use App\Entity\Notification;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

class NotificationService
{
    private $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    /**
     * Crée une nouvelle notification
     */
    public function createNotification(
        User $user,
        string $title,
        string $message,
        string $type = 'info',
        ?string $link = null,
        ?string $icon = null,
        array $data = []
    ): Notification {
        $notification = new Notification();
        $notification->setUser($user);
        $notification->setTitle($title);
        $notification->setMessage($message);
        $notification->setType($type);
        $notification->setLink($link);
        $notification->setIcon($icon);
        $notification->setData($data);
        $notification->setIsRead(false);

        $this->entityManager->persist($notification);
        $this->entityManager->flush();

        return $notification;
    }

    /**
     * Notifie tous les utilisateurs d'un nouveau cours
     */
    public function notifyNewCourse(string $courseTitle, string $courseId, string $language): void
    {
        $users = $this->entityManager->getRepository(User::class)->findAll();

        foreach ($users as $user) {
            $this->createNotification(
                $user,
                '🎉 Nouveau cours disponible !',
                "Un nouveau cours de {$language} a été ajouté : {$courseTitle}",
                'new_course',
                "/cours/{$courseId}",
                'fas fa-book',
                [
                    'course_id' => $courseId,
                    'course_title' => $courseTitle,
                    'language' => $language,
                    'timestamp' => time()
                ]
            );
        }
    }

    /**
     * Notifie un utilisateur spécifique d'un cours complété
     */
    public function notifyCourseCompleted(User $user, string $courseTitle, int $score): void
    {
        $this->createNotification(
            $user,
            '✅ Cours complété !',
            "Félicitations ! Vous avez complété le cours '{$courseTitle}' avec un score de {$score}%",
            'quiz_completed',
            '/progression',
            'fas fa-check-circle',
            [
                'course_title' => $courseTitle,
                'score' => $score,
                'timestamp' => time()
            ]
        );
    }

    /**
     * Marque une notification comme lue
     */
    public function markAsRead(int $notificationId): bool
    {
        $notification = $this->entityManager->getRepository(Notification::class)->find($notificationId);

        if (!$notification) {
            return false;
        }

        $notification->setIsRead(true);
        $this->entityManager->flush();

        return true;
    }

    /**
     * Marque toutes les notifications comme lues pour un utilisateur
     */
    public function markAllAsRead(User $user): void
    {
        $notifications = $this->entityManager->getRepository(Notification::class)
            ->findBy(['user' => $user, 'isRead' => false]);

        foreach ($notifications as $notification) {
            $notification->setIsRead(true);
        }

        $this->entityManager->flush();
    }

    /**
     * Récupère les notifications non lues d'un utilisateur
     */
    public function getUnreadNotifications(User $user): array
    {
        return $this->entityManager->getRepository(Notification::class)
            ->findBy([
                'user' => $user,
                'isRead' => false
            ], ['createdAt' => 'DESC']);
    }

    /**
     * Récupère toutes les notifications d'un utilisateur
     */
    public function getUserNotifications(User $user, int $limit = 10): array
    {
        return $this->entityManager->getRepository(Notification::class)
            ->findBy(
                ['user' => $user],
                ['createdAt' => 'DESC'],
                $limit
            );
    }

    /**
     * Supprime les notifications anciennes
     */
    public function cleanupOldNotifications(int $days = 30): void
    {
        $dateLimit = new \DateTime("-{$days} days");

        $qb = $this->entityManager->createQueryBuilder();
        $qb->delete(Notification::class, 'n')
            ->where('n.createdAt < :dateLimit')
            ->setParameter('dateLimit', $dateLimit)
            ->getQuery()
            ->execute();
    }
}