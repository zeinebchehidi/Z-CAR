<?php

namespace App\Tests\Service;

use App\Entity\Car;
use App\Service\PriceCalculator;
use PHPUnit\Framework\TestCase;

class PriceCalculatorTest extends TestCase
{
    private function car(string $pricePerDay): Car
    {
        return (new Car())->setPricePerDay($pricePerDay);
    }

    public function testSameDayCountsAsOneDay(): void
    {
        $day = new \DateTimeImmutable('2026-12-01');

        $this->assertSame(1, (new PriceCalculator())->countDays($day, $day));
        $this->assertSame('35.00', (new PriceCalculator())->calculateTotal($this->car('35.00'), $day, $day));
    }

    public function testStartAndEndDaysBothCount(): void
    {
        // 1st to 4th December = 4 days.
        $total = (new PriceCalculator())->calculateTotal(
            $this->car('120.00'),
            new \DateTimeImmutable('2026-12-01'),
            new \DateTimeImmutable('2026-12-04'),
        );

        $this->assertSame('480.00', $total);
    }

    public function testDecimalPricesAreExact(): void
    {
        // 35.10 x 3 is 105.29999... with floats.
        $total = (new PriceCalculator())->calculateTotal(
            $this->car('35.10'),
            new \DateTimeImmutable('2026-12-01'),
            new \DateTimeImmutable('2026-12-03'),
        );

        $this->assertSame('105.30', $total);
    }

    public function testEndBeforeStartIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new PriceCalculator())->countDays(new \DateTimeImmutable('2026-12-05'), new \DateTimeImmutable('2026-12-01'));
    }
}
