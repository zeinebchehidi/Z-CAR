<?php

namespace App\Tests\Service;

use App\Entity\Payment;
use App\Entity\Reservation;
use App\Enum\PaymentStatus;
use App\Enum\ReservationStatus;
use App\Service\ReservationStatusService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

class ReservationStatusServiceTest extends TestCase
{
    #[TestWith([ReservationStatus::Confirmed, PaymentStatus::Paid, 'today', true])]
    #[TestWith([ReservationStatus::Confirmed, PaymentStatus::Paid, 'tomorrow', false])]
    #[TestWith([ReservationStatus::Confirmed, PaymentStatus::Pending, 'today', false])]
    #[TestWith([ReservationStatus::Pending, PaymentStatus::Paid, 'today', false])]
    public function testOnlyAPaidAndStartedReservationCanBeCompleted(
        ReservationStatus $status,
        PaymentStatus $paymentStatus,
        string $start,
        bool $expected,
    ): void {
        $reservation = (new Reservation())
            ->setStatus($status)
            ->setStartDate(new \DateTimeImmutable($start))
            ->setPayment((new Payment())->setStatus($paymentStatus));

        $service = new ReservationStatusService($this->createStub(EntityManagerInterface::class));

        $this->assertSame($expected, $service->canComplete($reservation));
    }
}
