<?php

namespace App\Tests\Service;

use App\Entity\Reservation;
use App\Repository\ReservationRepository;
use App\Repository\ReviewRepository;
use App\Service\ReviewService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

class ReviewServiceTest extends TestCase
{
    // The rental ends on 10 December (included): the 48 hours are 11 and 12 December.
    #[TestWith(['2026-12-11 00:00:00', true])]
    #[TestWith(['2026-12-12 23:59:59', true])]
    #[TestWith(['2026-12-13 00:00:00', false])]
    public function testReviewPeriodLasts48HoursAfterTheRental(string $now, bool $expected): void
    {
        $rental = (new Reservation())->setEndDate(new \DateTimeImmutable('2026-12-10'));

        $service = new ReviewService(
            $this->createStub(EntityManagerInterface::class),
            $this->createStub(ReservationRepository::class),
            $this->createStub(ReviewRepository::class),
        );

        $this->assertSame($expected, $service->isReviewPeriodOpen($rental, new \DateTimeImmutable($now)));
    }
}
