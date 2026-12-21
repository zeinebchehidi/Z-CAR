<?php

namespace App\Repository;

use App\Entity\Car;
use App\Entity\Reservation;
use App\Entity\User;
use App\Enum\ReservationStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Reservation>
 */
class ReservationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reservation::class);
    }

    /**
     * Business rule 1: ids of the cars already booked for [start, end], i.e. that have a
     * non-cancelled reservation with start_date <= :end AND end_date >= :start.
     *
     * @return int[]
     */
    public function findBookedCarIds(\DateTimeImmutable $start, \DateTimeImmutable $end): array
    {
        return $this->createQueryBuilder('r')
            ->select('DISTINCT IDENTITY(r.car)')
            ->andWhere('r.status != :cancelled')
            ->andWhere('r.startDate <= :end')
            ->andWhere('r.endDate >= :start')
            ->setParameter('cancelled', ReservationStatus::Cancelled->value)
            ->setParameter('start', $start, Types::DATE_IMMUTABLE)
            ->setParameter('end', $end, Types::DATE_IMMUTABLE)
            ->getQuery()
            ->getSingleColumnResult();
    }

    /**
     * Business rule 1 for one car: it must be marked available AND not already booked for [start, end].
     */
    public function isCarAvailable(Car $car, \DateTimeImmutable $start, \DateTimeImmutable $end): bool
    {
        return $car->isAvailable() && !in_array($car->getId(), $this->findBookedCarIds($start, $end));
    }

    /**
     * Admin list: filter by status and by start/end date, newest first.
     *
     * @return Reservation[]
     */
    public function findByFilters(
        ?ReservationStatus $status,
        ?\DateTimeImmutable $from,
        ?\DateTimeImmutable $to
    ): array {
        $qb = $this->createQueryBuilder('r')
            ->innerJoin('r.user', 'u')->addSelect('u')
            ->innerJoin('r.car', 'c')->addSelect('c')
            ->leftJoin('r.payment', 'p')->addSelect('p')
            ->orderBy('r.createdAt', 'DESC')
            ->addOrderBy('r.id', 'DESC');

        if ($status !== null) {
            $qb->andWhere('r.status = :status')->setParameter('status', $status->value);
        }
        if ($from !== null) {
            $qb->andWhere('r.startDate >= :from')->setParameter('from', $from, Types::DATE_IMMUTABLE);
        }
        if ($to !== null) {
            $qb->andWhere('r.endDate <= :to')->setParameter('to', $to, Types::DATE_IMMUTABLE);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Dashboard: number of active reservations, i.e. still pending or confirmed
     * (not cancelled, not completed).
     */
    public function countActive(): int
    {
        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->andWhere('r.status IN (:statuses)')
            ->setParameter('statuses', [ReservationStatus::Pending->value, ReservationStatus::Confirmed->value])
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Dashboard: the most recent reservations, with their client and car loaded in the same query.
     *
     * @return Reservation[]
     */
    public function findLatest(int $limit = 5): array
    {
        return $this->createQueryBuilder('r')
            ->innerJoin('r.user', 'u')->addSelect('u')
            ->innerJoin('r.car', 'c')->addSelect('c')
            ->orderBy('r.createdAt', 'DESC')
            ->addOrderBy('r.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Client area: one client's reservations with their car and payment (one query), newest first.
     *
     * @return Reservation[]
     */
    public function findByUser(User $user): array
    {
        return $this->createQueryBuilder('r')
            ->innerJoin('r.car', 'c')->addSelect('c')
            ->leftJoin('r.payment', 'p')->addSelect('p')
            ->andWhere('r.user = :user')->setParameter('user', $user)
            ->orderBy('r.createdAt', 'DESC')
            ->addOrderBy('r.id', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
