<?php

namespace App\Service;

use App\Entity\Car;
use App\Entity\Payment;
use App\Entity\Reservation;
use App\Entity\User;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Creates reservations (business rules 1, 3 and 4).
 */
class BookingService
{
    public function __construct(
        private ReservationRepository $reservationRepository,
        private PriceCalculator $priceCalculator,
        private EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * Creates a pending reservation with its pending payment. The price is always computed here.
     *
     * @throws \DomainException if the car cannot be booked for these dates
     */
    public function book(User $user, Car $car, \DateTimeImmutable $start, \DateTimeImmutable $end): Reservation
    {
        // Checked again here (not only in the controller) so no code path can skip it.
        if (!$this->reservationRepository->isCarAvailable($car, $start, $end)) {
            throw new \DomainException('This car is not available for these dates.');
        }

        $totalPrice = $this->priceCalculator->calculateTotal($car, $start, $end);

        $reservation = (new Reservation())
            ->setUser($user)
            ->setCar($car)
            ->setStartDate($start)
            ->setEndDate($end)
            ->setTotalPrice($totalPrice);

        // Rule 4: the payment starts as pending (status default); the client picks card or cash later.
        $reservation->setPayment((new Payment())->setAmount($totalPrice));

        // cascade persist on Reservation::payment saves the payment too.
        $this->entityManager->persist($reservation);
        $this->entityManager->flush();

        return $reservation;
    }
}
