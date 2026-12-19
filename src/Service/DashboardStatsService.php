<?php

namespace App\Service;

use App\Entity\Car;
use App\Entity\Reservation;
use App\Repository\CarRepository;
use App\Repository\PaymentRepository;
use App\Repository\ReservationRepository;

/**
 * Figures shown on the admin dashboard.
 * Each figure comes from one repository query; this service only groups them.
 * - carCount: all cars in the catalogue
 * - activeReservations: reservations still pending or confirmed
 * - revenue: sum of the paid payments (refunded and pending ones are not counted)
 * - mostRentedCars: cars with the most non-cancelled reservations
 * - latestReservations: the most recent reservations
 */
class DashboardStatsService
{
    public function __construct(
        private readonly CarRepository $carRepository,
        private readonly ReservationRepository $reservationRepository,
        private readonly PaymentRepository $paymentRepository,
    ) {
    }

    /**
     * @return array{
     *     carCount: int,
     *     activeReservations: int,
     *     revenue: string,
     *     mostRentedCars: array<int, array{car: Car, rentals: int|string}>,
     *     latestReservations: Reservation[],
     * }
     */
    public function getStats(): array
    {
        return [
            'carCount' => $this->carRepository->count([]),
            'activeReservations' => $this->reservationRepository->countActive(),
            'revenue' => $this->paymentRepository->sumPaid(),
            'mostRentedCars' => $this->carRepository->findMostRented(5),
            'latestReservations' => $this->reservationRepository->findLatest(5),
        ];
    }
}
