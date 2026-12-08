<?php

namespace App\Booking\Application\Command\RemoveService;

use App\Booking\Application\ReadModel\ServiceView;

/**
 * Résultat de RemoveService : service supprimé, ou seulement désactivé parce que des réservations y sont rattachées.
 */
final class ServiceRemoval
{
    public const DELETED = 'deleted';
    public const DEACTIVATED = 'deactivated';

    private function __construct(
        /** deleted | deactivated */
        public readonly string $outcome,
        /** Service désactivé ; null s'il a été supprimé. */
        public readonly ?ServiceView $service,
    ) {}

    public static function deleted(): self
    {
        return new self(self::DELETED, null);
    }

    public static function deactivated(ServiceView $service): self
    {
        return new self(self::DEACTIVATED, $service);
    }
}
