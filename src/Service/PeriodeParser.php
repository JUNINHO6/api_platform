<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final class PeriodeParser
{
    public function parse(string $valeur, bool $finDeJournee): \DateTimeImmutable
    {
        $valeur = trim($valeur);
        if ('' === $valeur) {
            throw new BadRequestHttpException('Les paramètres debut et fin sont obligatoires.');
        }

        if (1 === preg_match('/^\d{4}-\d{2}-\d{2}$/', $valeur)) {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $valeur);
            if (false === $date) {
                throw new BadRequestHttpException('Date invalide. Utilisez AAAA-MM-JJ ou une date ISO 8601.');
            }

            return $finDeJournee ? $date->setTime(23, 59, 59, 999999) : $date;
        }

        try {
            return new \DateTimeImmutable($valeur);
        } catch (\Exception) {
            throw new BadRequestHttpException('Date invalide. Utilisez AAAA-MM-JJ ou une date ISO 8601.');
        }
    }
}
