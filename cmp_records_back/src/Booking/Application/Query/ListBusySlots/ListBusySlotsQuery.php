<?php

namespace App\Booking\Application\Query\ListBusySlots;

use App\Shared\Domain\ValueObject\UserId;

final class ListBusySlotsQuery
{
    /**
     * @throws \InvalidArgumentException si la période est vide, inversée ou dépasse un an
     */
    public function __construct(
        public readonly \DateTimeImmutable $from,
        public readonly \DateTimeImmutable $to,
        /** Utilisateur connecté (pour "mine") ; null = visiteur anonyme. */
        public readonly ?UserId $viewer = null,
    ) {
        if ($to <= $from || $from->diff($to)->days > 366) {
            throw new \InvalidArgumentException('Invalid range: "to" must be after "from", max 1 year.');
        }
    }
}
