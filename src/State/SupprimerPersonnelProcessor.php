<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\User;
use App\Repository\CommandeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * @implements ProcessorInterface<User, void>
 */
final class SupprimerPersonnelProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CommandeRepository $commandes,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): void
    {
        if (!$data instanceof User) {
            throw new \InvalidArgumentException('La suppression attend un utilisateur.');
        }

        if ($this->commandes->countByPersonnel($data) > 0) {
            throw new ConflictHttpException('Impossible de supprimer cet utilisateur : des commandes lui sont associées.');
        }

        $this->entityManager->remove($data);
        $this->entityManager->flush();
    }
}
