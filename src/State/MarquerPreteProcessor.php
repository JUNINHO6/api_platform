<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\User;
use App\Enum\Role;
use App\Enum\StatutCommande;
use App\Service\CommandeResolver;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * @implements ProcessorInterface<mixed, \App\Entity\Commande>
 */
final class MarquerPreteProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CommandeResolver $commandes,
        private readonly Security $security,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        $barman = $this->security->getUser();
        if (!$barman instanceof User || Role::BARMAN !== $barman->getRole()) {
            throw new AccessDeniedHttpException('Seul un barman peut marquer une commande comme prête.');
        }

        $commande = $this->commandes->from($data, $uriVariables);
        if (StatutCommande::EnCoursDePreparation !== $commande->getStatut()) {
            throw new ConflictHttpException('Seule une commande en cours de préparation peut être marquée prête.');
        }

        if ($commande->getBarman()?->getId() !== $barman->getId()) {
            throw new ConflictHttpException('Vous devez d\'abord vous attribuer la commande.');
        }

        $commande->setStatut(StatutCommande::Prete);
        $this->entityManager->flush();

        return $commande;
    }
}
