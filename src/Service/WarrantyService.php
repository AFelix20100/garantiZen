<?php

namespace App\Service;

use DateInterval;
use DateTimeImmutable;
use InvalidArgumentException;

class WarrantyService
{
    /**
     * @throws \DateMalformedIntervalStringException
     */
    public function calculateExpirationDate(DateTimeImmutable $startDate, int $duration, string $durationUnit): DateTimeImmutable
    {
        // Validation des valeurs acceptables pour l'unité de durée
        if (!in_array($durationUnit, ['M', 'Y'], true)) {
            throw new \InvalidArgumentException('Invalid duration unit. Allowed values are "month" or "year".');
        }

        // Construction de la chaîne de modification de date
        $intervalSpec = match ($durationUnit) {
            'M' => "P{$duration}M",
            'Y' => "P{$duration}Y",
            default => throw new InvalidArgumentException('Invalid duration unit. Allowed values are "M (month)" or "Y (year)".'),
        };

        // Retourne la nouvelle date calculée
        return $startDate->add(new DateInterval($intervalSpec));
    }

    public function calculateDuration(DateTimeImmutable $startDate, DateTimeImmutable $endDate): ?array
    {
        if ($endDate < $startDate) {
            throw new InvalidArgumentException('La date de fin doit être postérieure à la date de début.');
        }

        $interval = $startDate->diff($endDate);

        return [
            'years' => $interval->y,
            'months' => $interval->m,
            'days' => $interval->d,
            'formatted' => sprintf('%d année(s), %d mois, %d jour(s)', $interval->y, $interval->m, $interval->d)
        ];
    }
}
