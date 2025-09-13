<?php

namespace App\Service;

use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

class WarrantyService
{
    /**
     * Fonction permettant de calculer la date d'expiration d'une garantie.
     *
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


    /**
     * Fonction permettant de calculer le temps restant avant la fin de la garantie.
     *
     * @param DateTimeImmutable $endDate
     * @param string $timezone
     * @return array|null
     * @throws \DateMalformedStringException
     */
    public function calculateRemainingTime(DateTimeImmutable $endDate, string $timezone = "UTC"): ?array
    {
        $currentDate = new DateTimeImmutable('today', new DateTimeZone($timezone));

        if ($endDate < $currentDate) {
            // Si la garantie est expirée
            return null;
        }

        $interval = $currentDate->diff($endDate);

        return [
            'years' => $interval->y,
            'months' => $interval->m,
            'days' => $interval->d,
            'formatted' => sprintf('%d année(s), %d mois, %d jour(s)', $interval->y, $interval->m, $interval->d)
        ];
    }

    /**
     * Fonction permettant de vérifier si une garantie est expirée.
     *
     * @param DateTimeImmutable $endDate
     * @param string $timezone
     * @return bool
     * @throws \DateInvalidTimeZoneException
     */
    public function isWarrantyExpired(DateTimeImmutable $endDate, string $timezone = "UTC"): bool
    {
        $currentDate = new \DateTimeImmutable('today', new DateTimeZone($timezone));
        return $endDate < $currentDate;
    }

}
