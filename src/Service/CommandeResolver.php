<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Commande;
use App\Repository\CommandeRepository;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class CommandeResolver
{
    public function __construct(private readonly CommandeRepository $commandes)
    {
    }

    /**
     * @param array<string, mixed> $uriVariables
     */
    public function from(mixed $data, array $uriVariables): Commande
    {
        if ($data instanceof Commande) {
            return $data;
        }

        $id = $uriVariables['id'] ?? null;
        $commande = \is_numeric($id) ? $this->commandes->find((int) $id) : null;
        if (!$commande instanceof Commande) {
            throw new NotFoundHttpException('Commande introuvable.');
        }

        return $commande;
    }
}
