<?php

namespace App\Service;

use App\Entity\Car;
use App\Entity\Reservation;
use App\Entity\Review;
use App\Entity\User;
use App\Enum\ReservationStatus;
use App\Repository\ReservationRepository;
use App\Repository\ReviewRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Rule 7: a client can review a car only after a completed rental of it, within 48 hours after
 * the rental ends, and only once per car.
 * New reviews are hidden (isApproved = false) until an admin approves them.
 */
class ReviewService
{
    public const REFUSED_MESSAGE = 'You can review a car once, within 48 hours after your rental ends.';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ReservationRepository $reservationRepository,
        private readonly ReviewRepository $reviewRepository,
    ) {
    }

    public function canReview(User $user, Car $car): bool
    {
        if (null !== $this->reviewRepository->findOneBy(['user' => $user, 'car' => $car])) {
            return false;
        }

        $completedRentals = $this->reservationRepository->findBy(
            ['user' => $user, 'car' => $car, 'status' => ReservationStatus::Completed]
        );

        foreach ($completedRentals as $rental) {
            if ($this->isReviewPeriodOpen($rental, new \DateTimeImmutable())) {
                return true;
            }
        }

        return false;
    }

    /** The end day is part of the rental, so the 48 hours start at midnight after it. */
    public function isReviewPeriodOpen(Reservation $rental, \DateTimeImmutable $now): bool
    {
        return $now < $rental->getEndDate()->modify('+1 day +48 hours');
    }

    public function create(User $user, Car $car, Review $review): void
    {
        if (!$this->canReview($user, $car)) {
            throw new \DomainException(self::REFUSED_MESSAGE);
        }

        $review->setUser($user)->setCar($car)->setIsApproved(false);
        $this->entityManager->persist($review);
        $this->entityManager->flush();
    }
}
