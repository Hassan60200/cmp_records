<?php

namespace App\Dto;
use Symfony\Component\Validator\Constraints as Assert;

final class CreateBookingDto
{
    #[Assert\NotBlank] public string $startAt;
    #[Assert\NotBlank] public string $endAt;
    #[Assert\NotNull]  public string|int $service;
    public ?string $totalTime = null;

    /**
     * Le client de la réservation n'est plus lu dans le body (clé "user") :
     * c'est toujours l'utilisateur authentifié par le JWT.
     */
    public static function fromArray(array $data): self {
        foreach (['startAt', 'endAt', 'totalTime'] as $field) {
            if (isset($data[$field]) && !\is_string($data[$field]) && !\is_int($data[$field]) && !\is_float($data[$field])) {
                throw new \InvalidArgumentException(sprintf('"%s" must be a string.', $field));
            }
        }
        if (isset($data['service']) && !\is_string($data['service']) && !\is_int($data['service'])) {
            throw new \InvalidArgumentException('"service" must be a string or an integer.');
        }

        $d = new self();
        $d->startAt   = (string)($data['startAt'] ?? '');
        $d->endAt     = (string)($data['endAt'] ?? '');
        $d->service   = $data['service'] ?? '';
        $d->totalTime = isset($data['totalTime']) ? (string)$data['totalTime'] : null;
        return $d;
    }
}
