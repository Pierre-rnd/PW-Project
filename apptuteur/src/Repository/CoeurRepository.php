<?php

namespace App\Repository;

use App\Entity\Profil;
use App\Entity\Coeur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Coeur>
 */
class CoeurRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Coeur::class);
    }

    /**
     * Renvoie les coeurs envoyés par $moi qui ont reçu un coeur en retour.
     *
     * @return Coeur[]
     */
    public function findMatchs(Profil $moi): array
    {
        // c = coeur envoyé par $moi, r = coeur envoyé en retour par l'autre profil
        return $this->createQueryBuilder('c')
            ->innerJoin(Coeur::class, 'r', 'WITH',
                'r.emetteur = c.destinataire AND r.destinataire = c.emetteur')
            ->andWhere('c.emetteur = :moi')
            ->setParameter('moi', $moi)
            ->orderBy('c.dateEnvoi', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Renvoie les profils qui ont reçu le plus de coeurs.
     * À égalité, ils sont classés par pseudo.
     *
     * @return array liste de lignes ['pseudo' => ..., 'nombre' => ...]
     */
    public function lesPlusAimes(int $limite = 3): array
    {
        return $this->createQueryBuilder('c')
            ->select('d.pseudo AS pseudo, COUNT(c.id) AS nombre')
            ->join('c.destinataire', 'd')
            ->groupBy('d.id, d.pseudo')
            ->orderBy('nombre', 'DESC')
            ->addOrderBy('d.pseudo', 'ASC')
            ->setMaxResults($limite)
            ->getQuery()
            ->getArrayResult();
    }

    //    /**
    //     * @return Coeur[] Returns an array of Coeur objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('c')
    //            ->andWhere('c.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('c.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Coeur
    //    {
    //        return $this->createQueryBuilder('c')
    //            ->andWhere('c.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
