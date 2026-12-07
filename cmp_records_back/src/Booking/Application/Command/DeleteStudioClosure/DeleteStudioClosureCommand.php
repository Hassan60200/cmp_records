<?php

namespace App\Booking\Application\Command\DeleteStudioClosure;

final class DeleteStudioClosureCommand
{
    public function __construct(
        public readonly string $id,
    ) {}
}
