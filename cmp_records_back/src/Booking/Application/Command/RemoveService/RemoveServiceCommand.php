<?php

namespace App\Booking\Application\Command\RemoveService;

final class RemoveServiceCommand
{
    public function __construct(
        public readonly string $id,
    ) {}
}
