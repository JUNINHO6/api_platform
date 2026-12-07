<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Repository\CommandeRepository;

/**
 * @implements ProviderInterface<Commande>
 */
final class CommandesEnCoursProvider implements ProviderInterface
{
    public function __construct(private readonly CommandeRepository $commandes)
    {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        return $this->commandes->findEnCoursDePreparation();
    }
}
