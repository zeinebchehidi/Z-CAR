<?php

namespace App\Service;

use App\Entity\Reservation;
use App\Enum\PaymentMethod;
use App\Enum\PaymentStatus;
use App\Enum\ReservationStatus;
use Doctrine\ORM\EntityManagerInterface;

/**
 * What a client can do with their own reservation (rules 5 and 6).
 * Ownership is checked in the controller; this service only checks the business rules.
 * Status changes reuse ReservationStatusService and PaymentService (admin side) instead of copying them.
 */
class ClientReservationService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ReservationStatusService $reservationStatusService,
        private readonly PaymentService $paymentService,
    ) {
    }

    /** Rule 6: pending or confirmed, and the rental has not started yet. */
    public function canCancel(Reservation $reservation): bool
    {
        return $this->reservationStatusService->canCancel($reservation)
            && $reservation->getStartDate() > new \DateTimeImmutable('today');
    }

    /** Rule 6: a paid reservation is refunded when cancelled (refund() also cancels the reservation). */
    public function cancel(Reservation $reservation): void
    {
        if (!$this->canCancel($reservation)) {
            throw new \DomainException('This reservation can no longer be cancelled.');
        }

        $payment = $reservation->getPayment();
        if ($payment !== null && $this->paymentService->canRefund($payment)) {
            $this->paymentService->refund($payment);
        } else {
            $this->reservationStatusService->cancel($reservation);
        }
    }

    /** The payment is still pending and the reservation is still active. */
    public function canPay(Reservation $reservation): bool
    {
        return $reservation->getPayment()?->getStatus() === PaymentStatus::Pending
            && $this->reservationStatusService->canCancel($reservation);
    }

    /**
     * Rule 5: "card" is simulated (no gateway): paid at once, reservation confirmed.
     * "cash": the client pays at pickup, so the payment stays pending until an admin validates it.
     */
    public function pay(Reservation $reservation, PaymentMethod $method): void
    {
        if (!$this->canPay($reservation)) {
            throw new \DomainException('This reservation cannot be paid.');
        }

        $payment = $reservation->getPayment();
        $payment->setMethod($method);

        if ($method === PaymentMethod::Card) {
            $payment->setStatus(PaymentStatus::Paid)->setPaidAt(new \DateTimeImmutable());
            if ($this->reservationStatusService->canConfirm($reservation)) {
                $reservation->setStatus(ReservationStatus::Confirmed);
            }
        }

        $this->entityManager->flush();
    }
}
