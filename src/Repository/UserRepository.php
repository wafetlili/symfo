<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<User>
 *
 * @method User|null find($id, $lockMode = null, $lockVersion = null)
 * @method User|null findOneBy(array $criteria, array $orderBy = null)
 * @method User[]    findAll()
 * @method User[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class UserRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    /**
     * Calcule le nombre d'utilisateurs par rôle.
     *
     * @return array<string, int>
     */
    public function countUsersByRole(): array
    {
        $totalUsers = $this->count([]);

        // Compter les utilisateurs avec le rôle ROLE_ADMIN
        $adminCount = $this->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->where('u.roles LIKE :role')
            ->setParameter('role', '%"ROLE_ADMIN"%')
            ->getQuery()
            ->getSingleScalarResult();

        // Les utilisateurs normaux (apprenants) sont le total moins les administrateurs.
        $standardUsers = $totalUsers - $adminCount;

        return [
            'total' => (int) $totalUsers,
            'learners' => (int) $standardUsers,
            'admins' => (int) $adminCount,
        ];
    }

    /**
     * Trouve les utilisateurs actifs (connectés dans les dernières 30 jours)
     */
    public function findActiveUsers(int $days = 30): array
    {
        $date = new \DateTime();
        $date->modify("-$days days");

        return $this->createQueryBuilder('u')
            ->where('u.lastLogin IS NOT NULL')
            ->andWhere('u.lastLogin >= :date')
            ->setParameter('date', $date)
            ->orderBy('u.lastLogin', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les nouveaux utilisateurs (inscrits dans les dernières 7 jours)
     */
    public function findNewUsers(int $days = 7): array
    {
        $date = new \DateTime();
        $date->modify("-$days days");

        return $this->createQueryBuilder('u')
            ->where('u.createdAt IS NOT NULL')
            ->andWhere('u.createdAt >= :date')
            ->setParameter('date', $date)
            ->orderBy('u.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Calcule les statistiques d'inscription mensuelles
     */
    public function getMonthlyRegistrations(int $months = 12): array
    {
        $date = new \DateTime();
        $date->modify("-$months months");
        $date->setDate($date->format('Y'), $date->format('m'), 1);
        $date->setTime(0, 0, 0);

        $results = $this->createQueryBuilder('u')
            ->select("DATE_FORMAT(u.createdAt, '%Y-%m') as month, COUNT(u.id) as count")
            ->where('u.createdAt >= :date')
            ->setParameter('date', $date)
            ->groupBy('month')
            ->orderBy('month', 'ASC')
            ->getQuery()
            ->getResult();

        // Formatte les résultats pour Chart.js
        $labels = [];
        $data = [];

        foreach ($results as $result) {
            $labels[] = $result['month'];
            $data[] = (int)$result['count'];
        }

        return [
            'labels' => $labels,
            'data' => $data,
        ];
    }

    /**
     * Trouve les utilisateurs par rôle spécifique
     */
    public function findByRole(string $role): array
    {
        return $this->createQueryBuilder('u')
            ->where('u.roles LIKE :role')
            ->setParameter('role', '%"' . $role . '"%')
            ->orderBy('u.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Recherche des utilisateurs par terme (email, nom, prénom)
     */
    public function searchByTerm(string $term): array
    {
        return $this->createQueryBuilder('u')
            ->leftJoin('u.profile', 'p')
            ->where('u.email LIKE :term')
            ->orWhere('p.firstName LIKE :term')
            ->orWhere('p.lastName LIKE :term')
            ->orWhere('u.username LIKE :term')
            ->setParameter('term', '%' . $term . '%')
            ->orderBy('u.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupère les utilisateurs avec leurs profils pour l'administration
     */
    public function findAllWithProfiles(): array
    {
        return $this->createQueryBuilder('u')
            ->leftJoin('u.profile', 'p')
            ->addSelect('p')
            ->orderBy('u.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve un utilisateur avec toutes ses relations
     */
    public function findWithRelations(int $id): ?User
    {
        return $this->createQueryBuilder('u')
            ->leftJoin('u.profile', 'p')
            ->leftJoin('u.userProgress', 'up')
            ->addSelect('p', 'up')
            ->where('u.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Met à jour le dernier login de l'utilisateur
     */
    public function updateLastLogin(User $user): void
    {
        $user->setLastLogin(new \DateTime());
        $this->_em->persist($user);
        $this->_em->flush();
    }

    /**
     * Calcule le nombre d'utilisateurs par statut (actif/inactif)
     */
    public function countByStatus(): array
    {
        $activeCount = $this->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->where('u.isActive = :active')
            ->setParameter('active', true)
            ->getQuery()
            ->getSingleScalarResult();

        $totalUsers = $this->count([]);
        $inactiveCount = $totalUsers - $activeCount;

        return [
            'active' => (int) $activeCount,
            'inactive' => (int) $inactiveCount,
            'total' => (int) $totalUsers,
        ];
    }

    /**
     * Récupère les statistiques d'utilisation par heure du jour
     */
    public function getUsageByHour(): array
    {
        $results = $this->createQueryBuilder('u')
            ->select("HOUR(u.lastLogin) as hour, COUNT(u.id) as count")
            ->where('u.lastLogin IS NOT NULL')
            ->andWhere('u.lastLogin >= :date')
            ->setParameter('date', new \DateTime('-1 month'))
            ->groupBy('hour')
            ->orderBy('hour', 'ASC')
            ->getQuery()
            ->getResult();

        // Remplit toutes les heures (0-23)
        $data = array_fill(0, 24, 0);

        foreach ($results as $result) {
            $hour = (int)$result['hour'];
            $data[$hour] = (int)$result['count'];
        }

        $labels = array_map(fn($hour) => sprintf('%02d:00', $hour), range(0, 23));

        return [
            'labels' => $labels,
            'data' => $data,
        ];
    }

    /**
     * Trouve les utilisateurs ayant le plus de points
     */
    public function findTopUsersByPoints(int $limit = 10): array
    {
        return $this->createQueryBuilder('u')
            ->leftJoin('u.userProgress', 'up')
            ->select('u.id, u.username, u.email, SUM(up.total_points) as total_points')
            ->groupBy('u.id')
            ->orderBy('total_points', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Supprime les utilisateurs inactifs depuis plus de X jours
     */
    public function deleteInactiveUsers(int $days = 365): int
    {
        $date = new \DateTime();
        $date->modify("-$days days");

        $qb = $this->createQueryBuilder('u');
        $result = $qb->delete()
            ->where('u.lastLogin < :date OR u.lastLogin IS NULL')
            ->andWhere('u.roles NOT LIKE :adminRole')
            ->setParameter('date', $date)
            ->setParameter('adminRole', '%"ROLE_ADMIN"%')
            ->getQuery()
            ->execute();

        return $result;
    }

    /**
     * Met à jour les statistiques d'un utilisateur
     */
    public function updateUserStats(int $userId, array $stats): void
    {
        $user = $this->find($userId);

        if (!$user) {
            return;
        }

        // Mettre à jour les statistiques selon votre structure d'entité
        // Exemple: $user->setTotalPoints($stats['points'] ?? 0);
        // $user->setLastActivity(new \DateTime());

        $this->_em->persist($user);
        $this->_em->flush();
    }

    /**
     * Exporte les données utilisateur pour un rapport
     */
    public function exportUserData(array $userIds = []): array
    {
        $qb = $this->createQueryBuilder('u')
            ->leftJoin('u.profile', 'p')
            ->leftJoin('u.userProgress', 'up')
            ->select([
                'u.id',
                'u.username',
                'u.email',
                'u.createdAt',
                'u.lastLogin',
                'p.firstName',
                'p.lastName',
                'COUNT(DISTINCT up.id) as progress_count',
                'SUM(up.total_points) as total_points'
            ])
            ->groupBy('u.id');

        if (!empty($userIds)) {
            $qb->where('u.id IN (:ids)')
                ->setParameter('ids', $userIds);
        }

        return $qb->getQuery()->getResult();
    }
}