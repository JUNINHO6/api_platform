<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Commande;
use App\Enum\StatutCommande;
use App\Service\CommandeResolver;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * @implements ProcessorInterface<Commande, Commande>
 */
final class ModifierBoissonsProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CommandeResolver $commandes,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Commande
    {
        $commande = $this->commandes->from($data, $uriVariables);
        if (StatutCommande::Payee === $commande->getStatut()) {
            throw new ConflictHttpException('Les boissons d\'une commande payée ne peuvent plus être modifiées.');
        }

        $this->entityManager->flush();

        return $commande;
    }
}
