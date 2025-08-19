<?php

namespace App\Dto;
use Symfony\Component\Validator\Constraints as Assert;

final class CreateBookingDto
{
    #[Assert\NotBlank] public string $startAt;
    #[Assert\NotBlank] public string $endAt;
    #[Assert\NotBlank] public string $userIri;
    #[Assert\NotNull]  public string|int $service;
    public ?string $totalTime = null;

    public static function fromArray(array $data): self {
        $d = new self();
        $d->startAt   = (string)($data['startAt'] ?? '');
        $d->endAt     = (string)($data['endAt'] ?? '');
        $d->userIri   = (string)($data['user'] ?? '');
        $d->service   = $data['service'] ?? '';
        $d->totalTime = isset($data['totalTime']) ? (string)$data['totalTime'] : null;
        return $d;
    }
}
