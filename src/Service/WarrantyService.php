<?php

namespace App\Service;

class WarrantyService
{
    /**
     * @throws \DateMalformedIntervalStringException
     */
    public function calculateExpirationDate(\DateTimeImmutable $startDate, int $duration, string $durationUnit): \DateTimeImmutable
    {
        // Validation des valeurs acceptables pour l'unité de durée
        if (!in_array($durationUnit, ['M', 'Y'], true)) {
            throw new \InvalidArgumentException('Invalid duration unit. Allowed values are "month" or "year".');
        }

        // Construction de la chaîne de modification de date
        $intervalSpec = match ($durationUnit) {
            'M' => "P{$duration}M",
            'Y' => "P{$duration}Y",
            default => throw new \InvalidArgumentException('Invalid duration unit. Allowed values are "M (month)" or "Y (year)".'),
        };

        // Retourne la nouvelle date calculée
        return $startDate->add(new \DateInterval($intervalSpec));
    }

    public function calculateDuration()
    {
    }
}
