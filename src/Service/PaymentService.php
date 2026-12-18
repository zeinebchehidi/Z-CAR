<?php

namespace App\Service;

use App\Entity\Payment;
use App\Enum\PaymentMethod;
use App\Enum\PaymentStatus;
use App\Enum\ReservationStatus;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Business rules for the admin payment actions.
 * - Validate a cash payment: Pending -> Paid, and the reservation becomes Confirmed.
 * - Refund: Paid -> Refunded, and the reservation becomes Cancelled.
 * The payment and its reservation are saved together with a single flush.
 * The reservation transition rules come from ReservationStatusService (not duplicated here).
 */
class PaymentService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ReservationStatusService $reservationStatusService,
    ) {
    }

    /**
     * Only a pending cash payment can be validated, and the reservation
     * must still be pending or confirmed (not cancelled, not completed).
     */
    public function canValidateCash(Payment $payment): bool
    {
        return PaymentMethod::Cash === $payment->getMethod()
            && PaymentStatus::Pending === $payment->getStatus()
            && \in_array(
                $payment->getReservation()->getStatus(),
                [ReservationStatus::Pending, ReservationStatus::Confirmed],
                true,
            );
    }

    /**
     * Only a paid payment can be refunded, unless the rental is already completed.
     * A reservation that was cancelled earlier can still be refunded.
     */
    public function canRefund(Payment $payment): bool
    {
        return PaymentStatus::Paid === $payment->getStatus()
            && ReservationStatus::Completed !== $payment->getReservation()->getStatus();
    }

    /**
     * What the admin may do right now, used to show or hide the buttons.
     *
     * @return array{validate_cash: bool, refund: bool}
     */
    public function allowedActions(Payment $payment): array
    {
        return [
            'validate_cash' => $this->canValidateCash($payment),
            'refund' => $this->canRefund($payment),
        ];
    }

    public function validateCash(Payment $payment): void
    {
        if (!$this->canValidateCash($payment)) {
            throw new \DomainException('Only a pending cash payment on a pending or confirmed reservation can be validated.');
        }

        $reservation = $payment->getReservation();

        $payment->setStatus(PaymentStatus::Paid);
        $payment->setPaidAt(new \DateTimeImmutable());

        // A reservation that is already confirmed stays confirmed.
        if ($this->reservationStatusService->canConfirm($reservation)) {
            $reservation->setStatus(ReservationStatus::Confirmed);
        }

        $this->entityManager->flush();
    }

    public function refund(Payment $payment): void
    {
        if (!$this->canRefund($payment)) {
            throw new \DomainException('Only a paid payment can be refunded, and not for a completed reservation.');
        }

        $reservation = $payment->getReservation();

        $payment->setStatus(PaymentStatus::Refunded);

        // A reservation that is already cancelled stays cancelled.
        if ($this->reservationStatusService->canCancel($reservation)) {
            $reservation->setStatus(ReservationStatus::Cancelled);
        }

        $this->entityManager->flush();
    }
}