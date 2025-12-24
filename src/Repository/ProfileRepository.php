<?php

namespace App\Repository;

use App\Entity\Profile;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Profile>
 */
class ProfileRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Profile::class);
    }

    /**
     * Analyse les profils pour générer des statistiques sur les langues et niveaux d'apprentissage.
     */
    public function getLanguageLevelStats(): array
    {
        $profiles = $this->createQueryBuilder('p')
            ->select('p.languesAApprendre', 'p.niveauLangues')
            ->where('p.languesAApprendre IS NOT NULL')
            ->andWhere('p.niveauLangues IS NOT NULL')
            ->getQuery()
            ->getResult();

        $stats = [];
        $validLevels = ['Débutant', 'Intermédiaire', 'Avancé'];

        foreach ($profiles as $profile) {
            $rawLangs = $profile['languesAApprendre'];
            $niveau = $profile['niveauLangues'];

            if (!in_array($niveau, $validLevels)) {
                continue;
            }

            $langsArray = array_map('trim', explode(',', $rawLangs));

            foreach ($langsArray as $langue) {
                $langue = ucwords(strtolower($langue));

                if (!isset($stats[$langue])) {
                    $stats[$langue] = array_fill_keys($validLevels, 0);
                }

                if (isset($stats[$langue][$niveau])) {
                    $stats[$langue][$niveau]++;
                }
            }
        }

        return $stats;
    }

    /**
     * Récupère tous les profils avec leurs relations utilisateur et cours
     */
    public function findAllWithRelations(): array
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.user', 'u')
            ->addSelect('u')
            ->orderBy('p.updatedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Recherche les profils par nom ou email
     */
    public function searchByTerm(string $term): array
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.user', 'u')
            ->addSelect('u')
            ->where('p.nom LIKE :term')
            ->orWhere('p.prenom LIKE :term')
            ->orWhere('u.email LIKE :term')
            ->setParameter('term', '%' . $term . '%')
            ->orderBy('p.updatedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Filtre les profils par statut (actif/inactif)
     */
    public function findByStatus(bool $isActive): array
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.user', 'u')
            ->addSelect('u')
            ->where('u.isActive = :isActive')
            ->setParameter('isActive', $isActive)
            ->orderBy('p.updatedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve un profil par ID avec toutes ses relations
     */
    public function findWithRelations(int $id): ?Profile
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.user', 'u')
            ->addSelect('u')
            ->where('p.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Compte le nombre total de profils
     */
    public function countProfiles(): int
    {
        return $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }
}