<?php

namespace App\User\Application\Command\CreateCustomerByAdmin;

use App\Shared\Domain\ValueObject\UserId;

/**
 * Résultat de la création : id du compte et envoi effectif de l'invitation (false : e-mail en échec, journalisé ;
 * le compte existe, l'admin peut renvoyer l'invitation).
 */
final class CustomerCreatedByAdmin
{
    public function __construct(
        public readonly UserId $userId,
        public readonly bool $invitationSent,
    ) {}
}
