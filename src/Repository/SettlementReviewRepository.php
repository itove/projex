<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\SettlementReview;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<SettlementReview>
 */
class SettlementReviewRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SettlementReview::class);
    }

    /**
     * @return SettlementReview[]
     */
    public function findRecent(int $limit = 10): array
    {
        return $this->createQueryBuilder('sr')
            ->orderBy('sr.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return SettlementReview[]
     */
    public function findByReviewDate(\DateTimeInterface $startDate, \DateTimeInterface $endDate): array
    {
        return $this->createQueryBuilder('sr')
            ->where('sr.reviewDate BETWEEN :startDate AND :endDate')
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate)
            ->orderBy('sr.reviewDate', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
