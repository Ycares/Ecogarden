<?php

namespace App\Repository;

use App\Entity\Conseil;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<User>
 */
class ConseilRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Conseil::class);
    }

    public function findByMonth(int $month): array
    {
      $conn = $this->getEntityManager()->getConnection();
      $ids  = $conn->fetchFirstColumn(
          'SELECT id FROM conseils WHERE JSON_CONTAINS(months, :needle) = 1 ORDER BY created_at DESC',
          ['needle' => json_encode([$month])]
      );

      if (!$ids) return [];

      return $this->createQueryBuilder('c')
          ->andWhere('c.id IN (:ids)')
          ->setParameter('ids', $ids)
          ->orderBy('c.createdAt', 'DESC')
          ->getQuery()
          ->getResult();
    }

//    /**
//     * @return Conseil[] Returns an array of User objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('u')
//            ->andWhere('u.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('u.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?User
//    {
//        return $this->createQueryBuilder('u')
//            ->andWhere('u.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
