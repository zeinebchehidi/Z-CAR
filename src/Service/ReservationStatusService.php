<?php

namespace App\Service;

use App\Entity\Reservation;
use App\Enum\PaymentStatus;
use App\Enum\ReservationStatus;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Business rules for the reservation status: which transitions are allowed, and applying them.
 * Allowed: Pending -> Confirmed | Cancelled, Confirmed -> Completed | Cancelled.
 * Cancelled and Completed are final.
 * Cancelling a reservation whose payment is Paid also marks the payment as Refunded (rule 6).
 */
class ReservationStatusService
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function canConfirm(Reservation $reservation): bool
    {
        return ReservationStatus::Pending === $reservation->getStatus();
    }

    public function canCancel(Reservation $reservation): bool
    {
        return \in_array($reservation->getStatus(), [ReservationStatus::Pending, ReservationStatus::Confirmed], true);
    }

    /** The rental must have started and be paid: a payment can no longer be validated once completed. */
    public function canComplete(Reservation $reservation): bool
    {
        return ReservationStatus::Confirmed === $reservation->getStatus()
            && PaymentStatus::Paid === $reservation->getPayment()?->getStatus()
            && $reservation->getStartDate() <= new \DateTimeImmutable('today');
    }

    /**
     * What the admin may do right now, used to show or hide the buttons.
     *
     * @return array{confirm: bool, cancel: bool, complete: bool}
     */
    public function allowedActions(Reservation $reservation): array
    {
        return [
            'confirm' => $this->canConfirm($reservation),
            'cancel' => $this->canCancel($reservation),
            'complete' => $this->canComplete($reservation),
        ];
    }

    public function confirm(Reservation $reservation): void
    {
        if (!$this->canConfirm($reservation)) {
            throw new \DomainException('Only a pending reservation can be confirmed.');
        }

        $reservation->setStatus(ReservationStatus::Confirmed);
        $this->entityManager->flush();
    }

    public function cancel(Reservation $reservation): void
    {
        if (!$this->canCancel($reservation)) {
            throw new \DomainException('Only a pending or confirmed reservation can be cancelled.');
        }

        $reservation->setStatus(ReservationStatus::Cancelled);

        // Rule 6: a reservation that was already paid is refunded when it is cancelled.
        // (PaymentService is not used here: it already depends on this service.)
        $payment = $reservation->getPayment();
        if (null !== $payment && PaymentStatus::Paid === $payment->getStatus()) {
            $payment->setStatus(PaymentStatus::Refunded);
        }

        $this->entityManager->flush();
    }

    public function complete(Reservation $reservation): void
    {
        if (!$this->canComplete($reservation)) {
            throw new \DomainException('Only a confirmed and paid reservation that has started can be marked as completed.');
        }

        $reservation->setStatus(ReservationStatus::Completed);
        $this->entityManager->flush();
    }
}