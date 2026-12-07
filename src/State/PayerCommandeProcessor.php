<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Enum\StatutCommande;
use App\Service\CommandeResolver;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * @implements ProcessorInterface<mixed, \App\Entity\Commande>
 */
final class PayerCommandeProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CommandeResolver $commandes,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        $commande = $this->commandes->from($data, $uriVariables);
        if (StatutCommande::Payee === $commande->getStatut()) {
            throw new ConflictHttpException('Cette commande est déjà payée.');
        }

        $commande->setStatut(StatutCommande::Payee);
        $commande->setDatePaiement(new \DateTimeImmutable());
        $this->entityManager->flush();

        return $commande;
    }
}
