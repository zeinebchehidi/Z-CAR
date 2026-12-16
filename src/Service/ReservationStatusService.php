<?php

namespace App\Service;

use App\Entity\Reservation;
use App\Enum\ReservationStatus;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Business rules for the reservation status: which transitions are allowed, and applying them.
 * Allowed: Pending -> Confirmed | Cancelled, Confirmed -> Completed | Cancelled.
 * Cancelled and Completed are final.
 * Refunding the payment on cancel is NOT handled here yet (payments step).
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

    public function canComplete(Reservation $reservation): bool
    {
        return ReservationStatus::Confirmed === $reservation->getStatus();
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
        $this->entityManager->flush();
    }

    public function complete(Reservation $reservation): void
    {
        if (!$this->canComplete($reservation)) {
            throw new \DomainException('Only a confirmed reservation can be marked as completed.');
        }

        $reservation->setStatus(ReservationStatus::Completed);
        $this->entityManager->flush();
    }
}