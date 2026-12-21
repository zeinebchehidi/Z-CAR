<?php

namespace App\Service;

use App\Entity\Car;
use App\Entity\Review;
use App\Entity\User;
use App\Enum\ReservationStatus;
use App\Repository\ReservationRepository;
use App\Repository\ReviewRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Rule 7: a client can review a car only after a completed rental of it, and only once per car.
 * New reviews are hidden (isApproved = false) until an admin approves them.
 */
class ReviewService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ReservationRepository $reservationRepository,
        private readonly ReviewRepository $reviewRepository,
    ) {
    }

    public function canReview(User $user, Car $car): bool
    {
        $hasCompletedRental = null !== $this->reservationRepository->findOneBy(
            ['user' => $user, 'car' => $car, 'status' => ReservationStatus::Completed]
        );

        return $hasCompletedRental && null === $this->reviewRepository->findOneBy(['user' => $user, 'car' => $car]);
    }

    public function create(User $user, Car $car, Review $review): void
    {
        if (!$this->canReview($user, $car)) {
            throw new \DomainException('You can review a car once, after you have rented it.');
        }

        $review->setUser($user)->setCar($car)->setIsApproved(false);
        $this->entityManager->persist($review);
        $this->entityManager->flush();
    }
}
