<?php

namespace App\Repository;

use App\Entity\Payment;
use App\Enum\PaymentStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Payment>
 */
class PaymentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Payment::class);
    }

    /**
     * Payments for the admin list, newest first, optionally filtered by status.
     * The reservation, its client and its car are loaded in the same query
     * (addSelect), so the list page does not run one extra query per row.
     *
     * @return Payment[]
     */
    public function findByFilters(?PaymentStatus $status = null): array
    {
        $queryBuilder = $this->createQueryBuilder('p')
            ->addSelect('r', 'u', 'c')
            ->join('p.reservation', 'r')
            ->join('r.user', 'u')
            ->join('r.car', 'c')
            ->orderBy('p.id', 'DESC');

        if (null !== $status) {
            $queryBuilder
                ->andWhere('p.status = :status')
                ->setParameter('status', $status);
        }

        return $queryBuilder->getQuery()->getResult();
    }
}