<?php

namespace App\User\Application\Query\ExportPersonalData;

use App\Shared\Domain\ValueObject\UserId;

final class ExportPersonalDataQuery
{
    public function __construct(
        /** Utilisateur connecté (JWT) : un client n'exporte que ses propres données. */
        public readonly UserId $userId,
    ) {}
}
