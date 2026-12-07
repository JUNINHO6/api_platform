<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Boisson;
use App\Repository\CommandeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * @implements ProcessorInterface<Boisson, void>
 */
final class SupprimerBoissonProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CommandeRepository $commandes,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): void
    {
        if (!$data instanceof Boisson) {
            throw new \InvalidArgumentException('La suppression attend une boisson.');
        }

        if ($this->commandes->countByBoisson($data) > 0) {
            throw new ConflictHttpException('Cette boisson est utilisée dans une commande et ne peut pas être supprimée.');
        }

        $this->entityManager->remove($data);
        $this->entityManager->flush();
    }
}
