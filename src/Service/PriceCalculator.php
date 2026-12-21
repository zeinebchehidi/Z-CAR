<?php

namespace App\Service;

use App\Entity\Car;

/**
 * Business rule 3: total price = number of days (start and end day both count) x car price per day.
 */
class PriceCalculator
{
    public function countDays(\DateTimeInterface $start, \DateTimeInterface $end): int
    {
        if ($end < $start) {
            throw new \InvalidArgumentException('The end date must be on or after the start date.');
        }

        return $start->diff($end)->days + 1;
    }

    /**
     * Returns the total as a decimal string (e.g. "105.30"), the format Doctrine uses for DECIMAL columns.
     */
    public function calculateTotal(Car $car, \DateTimeInterface $start, \DateTimeInterface $end): string
    {
        // Work in hundredths (the column has 2 decimals) with integers: floats would give 105.29999...
        $pricePerDay = (int) round((float) $car->getPricePerDay() * 100);
        $total = $pricePerDay * $this->countDays($start, $end);

        return sprintf('%d.%02d', intdiv($total, 100), $total % 100);
    }
}
