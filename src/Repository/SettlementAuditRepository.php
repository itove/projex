<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\SettlementAudit;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<SettlementAudit>
 */
class SettlementAuditRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SettlementAudit::class);
    }

    /**
     * @return SettlementAudit[]
     */
    public function findRecent(int $limit = 10): array
    {
        return $this->createQueryBuilder('sa')
            ->orderBy('sa.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return SettlementAudit[]
     */
    public function findByAuditDate(\DateTimeInterface $startDate, \DateTimeInterface $endDate): array
    {
        return $this->createQueryBuilder('sa')
            ->where('sa.auditDate BETWEEN :startDate AND :endDate')
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate)
            ->orderBy('sa.auditDate', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
