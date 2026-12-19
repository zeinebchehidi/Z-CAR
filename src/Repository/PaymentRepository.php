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

    /**
     * Dashboard: revenue, i.e. the sum of the paid payments.
     * Pending payments are not counted, and neither are refunded ones.
     * Returned as a string like the amount column ("1234.50"), to avoid float rounding errors.
     */
    public function sumPaid(): string
    {
        $total = $this->createQueryBuilder('p')
            ->select('SUM(p.amount)')
            ->andWhere('p.status = :paid')
            ->setParameter('paid', PaymentStatus::Paid)
            ->getQuery()
            ->getSingleScalarResult();

        // SUM() returns null when there is no paid payment at all.
        return null === $total ? '0.00' : (string) $total;
    }
}