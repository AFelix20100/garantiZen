<?php

declare(strict_types=1);

namespace App\Twig;

use Twig\Attribute\AsTwigFunction;
use App\Entity\Warranty;
use App\Service\WarrantyService;

class WarrantyExtension
{
    public function __construct(private readonly WarrantyService $warrantyService) {}

    /**
     * @throws \DateInvalidTimeZoneException
     */
    #[AsTwigFunction('warrantyIsActive')]
    public function isWarrantyActive(Warranty $warranty): bool
    {
        // La méthode isWarrantyExpired renvoie true si expirée, donc on inverse
        return !$this->warrantyService->isWarrantyExpired($warranty->getEndDate());
    }
}
