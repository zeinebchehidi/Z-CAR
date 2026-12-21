<?php

namespace App\Repository;

use App\Entity\Review;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Review>
 */
class ReviewRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Review::class);
    }

    /**
     * Average rating of approved reviews for every car, in one query (for the car cards).
     *
     * @return array<int, float> car id => average rating
     */
    public function findAverageRatings(): array
    {
        $rows = $this->createQueryBuilder('r')
            ->select('IDENTITY(r.car) AS carId', 'AVG(r.rating) AS average')
            ->andWhere('r.isApproved = true')
            ->groupBy('r.car')
            ->getQuery()
            ->getArrayResult();

        return array_map('floatval', array_column($rows, 'average', 'carId'));
    }


    /**
     * Reviews for the admin list, newest first, optionally filtered:
     * true = approved only, false = waiting for approval only, null = all.
     * The client and the car are loaded in the same query (addSelect),
     * so the list page does not run one extra query per row.
     *
     * @return Review[]
     */
    public function findByFilters(?bool $approved = null): array
    {
        $queryBuilder = $this->createQueryBuilder('r')
            ->addSelect('u', 'c')
            ->join('r.user', 'u')
            ->join('r.car', 'c')
            ->orderBy('r.createdAt', 'DESC')
            ->addOrderBy('r.id', 'DESC');

        if (null !== $approved) {
            $queryBuilder
                ->andWhere('r.isApproved = :approved')
                ->setParameter('approved', $approved);
        }

        return $queryBuilder->getQuery()->getResult();
    }
}
