<?php

namespace App\Repository;

use App\Entity\Cours;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Cours>
 */
class CoursRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Cours::class);
    }

    // === Méthodes existantes ===
    public function findAllGroupedByMatiere(): array
    {
        $cours = $this->createQueryBuilder('c')
            ->orderBy('c.nomMatiere', 'ASC')
            ->addOrderBy('c.niveau', 'ASC')
            ->getQuery()
            ->getResult();

        $grouped = [];
        foreach ($cours as $cour) {
            $matiere = $cour->getNomMatiere();
            $niveau = $cour->getNiveau();

            if (!isset($grouped[$matiere])) {
                $grouped[$matiere] = [];
            }

            if (!isset($grouped[$matiere][$niveau])) {
                $grouped[$matiere][$niveau] = [];
            }

            $grouped[$matiere][$niveau][] = $cour;
        }

        return $grouped;
    }

    public function findByMatiereAndNiveau(string $matiere, string $niveau): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.nomMatiere = :matiere')
            ->andWhere('c.niveau = :niveau')
            ->setParameter('matiere', $matiere)
            ->setParameter('niveau', $niveau)
            ->orderBy('c.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findMatieresDisponibles(): array
    {
        return $this->createQueryBuilder('c')
            ->select('DISTINCT c.nomMatiere')
            ->orderBy('c.nomMatiere', 'ASC')
            ->getQuery()
            ->getSingleColumnResult();
    }

    public function findLatest(int $max = 5): array
    {
        return $this->createQueryBuilder('c')
            ->orderBy('c.createdAt', 'DESC')
            ->setMaxResults($max)
            ->getQuery()
            ->getResult();
    }

    // === Nouvelles méthodes pour le dashboard ===

    // Total de tous les cours
    public function countTotalCourses(): int
    {
        return (int) $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    // Total des cours par niveau (SANS PARAMÈTRE) - version originale
    public function countByNiveauArray(): array  // CHANGÉ LE NOM ICI
    {
        $qb = $this->createQueryBuilder('c')
            ->select('c.niveau as niveau, COUNT(c.id) as total')
            ->groupBy('c.niveau')
            ->orderBy('c.niveau', 'ASC');

        $result = $qb->getQuery()->getResult();

        $stats = [
            'débutant' => 0,
            'intermédiaire' => 0,
            'avancé' => 0
        ];

        foreach ($result as $row) {
            $niveau = strtolower($row['niveau']);
            if (array_key_exists($niveau, $stats)) {
                $stats[$niveau] = (int) $row['total'];
            }
        }

        return $stats;
    }

    // Pour compatibilité avec l'ancien code
    public function countCoursByNiveau(): array
    {
        return $this->createQueryBuilder('c')
            ->select('c.niveau, COUNT(c.id) as count')
            ->groupBy('c.niveau')
            ->orderBy('c.niveau', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findRecentCours(int $limit = 4): array
    {
        return $this->createQueryBuilder('c')
            ->orderBy('c.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function countCoursByMatiere(): array
    {
        return $this->createQueryBuilder('c')
            ->select('c.nomMatiere, COUNT(c.id) as count')
            ->groupBy('c.nomMatiere')
            ->orderBy('count', 'DESC')
            ->getQuery()
            ->getResult();
    }

    // === AJOUTEZ CES MÉTHODES MANQUANTES ===

    // Méthode manquante: countTotalCours (alias de countTotalCourses pour compatibilité)
    public function countTotalCours(): int
    {
        return $this->countTotalCourses();
    }

    // Méthode manquante: getTotalEstimatedTime
    public function getTotalEstimatedTime(): float
    {
        $cours = $this->findAll();
        $totalTime = 0;

        foreach ($cours as $cour) {
            $duree = $cour->getDureeEstimee();
            if ($duree) {
                // Extraire les heures (ex: "2-3 heures" -> prendre 2.5)
                if (preg_match('/(\d+)-(\d+)/', $duree, $matches)) {
                    $totalTime += ($matches[1] + $matches[2]) / 2;
                } elseif (preg_match('/(\d+)/', $duree, $matches)) {
                    $totalTime += (int)$matches[1];
                }
            }
        }

        return $totalTime;
    }

    // Méthode manquante: countByNiveau (AVEC PARAMÈTRE) - version avec paramètre
    public function countByNiveau(string $niveau): int
    {
        return $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->where('c.niveau = :niveau')
            ->setParameter('niveau', $niveau)
            ->getQuery()
            ->getSingleScalarResult();
    }

    // Méthode manquante: count (méthode standard Doctrine)
    public function count(array $criteria = []): int
    {
        return parent::count($criteria);
    }
}