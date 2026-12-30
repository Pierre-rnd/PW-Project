<?php

namespace App\Repository;

use App\Entity\Profil;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\DBAL\Types\Types;

/**
 * @extends ServiceEntityRepository<Profil>
 */
class ProfilRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Profil::class);
    }

    /** @return Profil[] */
    public function rechercher(string $ville, string $pseudo): array
    {
        $qb = $this->createQueryBuilder('p')
            ->andWhere('p.actif = :actif')
            ->setParameter('actif', true)
            ->orderBy('p.pseudo', 'ASC');
        if ($ville !== '') {
            $qb->andWhere('p.ville = :ville')
            ->setParameter('ville', $ville);
        }
        if ($pseudo !== '') {
        // Ajouter p.pseudo LIKE :pseudo
        // Lier le paramètre à '%' . $pseudo . '%'
            $qb->andWhere('p.pseudo LIKE :pseudo')
            ->setParameter('pseudo', '%' . $pseudo . '%');
        }
        return $qb->getQuery()->getResult();
    }

    /**
     * Renvoie les profils actifs qui ne sont pas dans $exclus (liste d'ids),
     * du plus récent au plus ancien. Un âge à null n'est pas filtré.
     *
     * @return Profil[]
     */
    public function decouvrir(array $exclus, string $ville, ?int $ageMin, ?int $ageMax): array
    {
        $aujourdhui = new \DateTimeImmutable('today');

        $qb = $this->createQueryBuilder('p')
            ->andWhere('p.actif = :actif')
            ->setParameter('actif', true)
            ->andWhere('p.id NOT IN (:exclus)')
            ->setParameter('exclus', $exclus)
            ->orderBy('p.dateInscription', 'DESC');

        if ($ville !== '') {
            $qb->andWhere('p.ville = :ville')
                ->setParameter('ville', $ville);
        }

        // Avoir au moins 25 ans = être né au plus tard il y a 25 ans jour pour jour
        if ($ageMin !== null) {
            $qb->andWhere('p.dateNaissance <= :neAvant')
                ->setParameter('neAvant', $aujourdhui->modify("-{$ageMin} years"), Types::DATE_IMMUTABLE);
        }

        // Avoir au plus 30 ans = ne pas avoir encore 31 ans, d'où le + 1
        if ($ageMax !== null) {
            $anneesMax = $ageMax + 1;
            $qb->andWhere('p.dateNaissance > :neApres')
                ->setParameter('neApres', $aujourdhui->modify("-{$anneesMax} years"), Types::DATE_IMMUTABLE);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Compte les profils actifs de chaque ville, de la plus à la moins représentée.
     *
     * @return array liste de lignes ['ville' => ..., 'nombre' => ...]
     */
    public function compterParVille(): array
    {
        return $this->createQueryBuilder('p')
            ->select('p.ville AS ville, COUNT(p.id) AS nombre')
            ->andWhere('p.actif = :actif')
            ->setParameter('actif', true)
            ->groupBy('p.ville')
            ->orderBy('nombre', 'DESC')
            ->getQuery()
            ->getArrayResult();
    }

    //    /**
    //     * @return Profil[] Returns an array of Profil objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('p')
    //            ->andWhere('p.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('p.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Profil
    //    {
    //        return $this->createQueryBuilder('p')
    //            ->andWhere('p.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
