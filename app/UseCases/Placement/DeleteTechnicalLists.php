<?php

declare(strict_types=1);

namespace App\UseCases\Placement;

use App\Repositories\PlacementTestRepository;

/**
 * "Only the technical list stays saved, and I can delete it in the settings" (spec, section 4.4).
 */
final class DeleteTechnicalLists
{
    public function __construct(private readonly PlacementTestRepository $placements) {}

    public function execute(): void
    {
        $this->placements->deleteTechnicalLists();
    }
}
