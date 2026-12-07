<?php

declare(strict_types=1);

namespace App\Enum;

final class Role
{
    public const PATRON = 'ROLE_PATRON';
    public const BARMAN = 'ROLE_BARMAN';
    public const SERVEUR = 'ROLE_SERVEUR';

    /** @var list<string> */
    public const GERES_PAR_LE_PATRON = [self::SERVEUR, self::BARMAN];
}
