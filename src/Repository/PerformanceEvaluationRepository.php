<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\PerformanceEvaluation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PerformanceEvaluation>
 */
class PerformanceEvaluationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PerformanceEvaluation::class);
    }

    /**
     * @return PerformanceEvaluation[]
     */
    public function findRecent(int $limit = 10): array
    {
        return $this->createQueryBuilder('pe')
            ->orderBy('pe.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return PerformanceEvaluation[]
     */
    public function findByEvaluationDate(\DateTimeInterface $startDate, \DateTimeInterface $endDate): array
    {
        return $this->createQueryBuilder('pe')
            ->where('pe.evaluationDate BETWEEN :startDate AND :endDate')
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate)
            ->orderBy('pe.evaluationDate', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
