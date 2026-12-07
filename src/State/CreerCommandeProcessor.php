<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Commande;
use App\Entity\User;
use App\Enum\Role;
use App\Enum\StatutCommande;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * @implements ProcessorInterface<Commande, Commande>
 */
final class CreerCommandeProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly Security $security,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Commande
    {
        if (!$data instanceof Commande) {
            throw new \InvalidArgumentException('La création de commande attend une Commande.');
        }

        $serveur = $this->security->getUser();
        if (!$serveur instanceof User || Role::SERVEUR !== $serveur->getRole()) {
            throw new AccessDeniedHttpException('Seul un serveur peut enregistrer une commande.');
        }

        $data->setCreatedAt(new \DateTimeImmutable());
        $data->setServeur($serveur);
        $data->setBarman(null);
        $data->setStatut(StatutCommande::EnCoursDePreparation);
        $data->setDatePaiement(null);

        $this->entityManager->persist($data);
        $this->entityManager->flush();

        return $data;
    }
}
