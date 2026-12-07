<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Repository\CommandeRepository;
use App\Service\PeriodeParser;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * @implements ProviderInterface<Commande>
 */
final class CommandesPeriodeProvider implements ProviderInterface
{
    public function __construct(
        private readonly CommandeRepository $commandes,
        private readonly PeriodeParser $periodeParser,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $request = $context['request'] ?? null;
        if (!$request instanceof Request) {
            throw new BadRequestHttpException('Requête invalide.');
        }

        $filters = $context['filters'] ?? $request->query->all();
        $debut = $filters['debut'] ?? $request->query->get('debut');
        $fin = $filters['fin'] ?? $request->query->get('fin');

        if (!\is_string($debut) || !\is_string($fin)) {
            throw new BadRequestHttpException('Les paramètres debut et fin sont obligatoires.');
        }

        $dateDebut = $this->periodeParser->parse($debut, false);
        $dateFin = $this->periodeParser->parse($fin, true);
        if ($dateFin < $dateDebut) {
            throw new BadRequestHttpException('La date de fin doit être postérieure ou égale à la date de début.');
        }

        return $this->commandes->findByPeriode($dateDebut, $dateFin);
    }
}
