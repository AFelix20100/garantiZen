<?php

namespace App\Repository;

use App\Entity\User;
use App\Entity\Warranty;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Warranty>
 */
class WarrantyRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Warranty::class);
    }

    public function countActiveGarantiesByUser(User $user): int
    {
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

        return $this->createQueryBuilder('w')
            ->select('COUNT(w.id)')
            ->where('w.endDate >= :now')
            ->andWhere('w.user = :user')
            ->setParameter('user', $user)
            ->setParameter('now', $now)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countExpiredGarantiesByUser(User $user): int
    {
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

        return $this->createQueryBuilder('w')
            ->select('COUNT(w.id)')
            ->where('w.endDate < :now')
            ->andWhere('w.user = :user')
            ->setParameter('user', $user)
            ->setParameter('now', $now)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countGarantiesByUser(User $user): int
    {
        return $this->createQueryBuilder('w')
            ->select('COUNT(w.id)')
            ->where('w.user = :user')
            ->setParameter('user', $user)
            ->getQuery()
            ->getSingleScalarResult();
    }
    
    public function findExpiringSoon(User $user, int $days = 30): array
    {
        $now = new \DateTimeImmutable('today');
        $soon = $now->modify("+{$days} days");

        return $this->createQueryBuilder('w')
            ->where('w.user = :user')
            ->andWhere('w.endDate >= :now')
            ->andWhere('w.endDate <= :soon')
            ->setParameter('user', $user)
            ->setParameter('now', $now)
            ->setParameter('soon', $soon)
            ->orderBy('w.endDate', 'ASC')
            ->getQuery()
            ->getResult();
    }

    //    /**
    //     * @return Warranty[] Returns an array of Warranty objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('w')
    //            ->andWhere('w.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('w.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Warranty
    //    {
    //        return $this->createQueryBuilder('w')
    //            ->andWhere('w.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
