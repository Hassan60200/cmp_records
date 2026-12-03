<?php

namespace App\User\Domain\ValueObject;

use App\User\Domain\Exception\InvalidUserDataException;

/**
 * Prénom et nom, non vides, 255 caractères maximum chacun.
 */
final class PersonName
{
    private function __construct(
        private readonly string $firstName,
        private readonly string $lastName,
    ) {
    }

    public static function create(string $firstName, string $lastName): self
    {
        $firstName = trim($firstName);
        $lastName = trim($lastName);

        foreach (['firstName' => $firstName, 'lastName' => $lastName] as $field => $value) {
            if ('' === $value) {
                throw new InvalidUserDataException(sprintf('"%s" must not be blank.', $field));
            }
            if (mb_strlen($value) > 255) {
                throw new InvalidUserDataException(sprintf('"%s" must be at most 255 characters.', $field));
            }
        }

        return new self($firstName, $lastName);
    }

    public function withFirstName(string $firstName): self
    {
        return self::create($firstName, $this->lastName);
    }

    public function withLastName(string $lastName): self
    {
        return self::create($this->firstName, $lastName);
    }

    public function firstName(): string { return $this->firstName; }
    public function lastName(): string { return $this->lastName; }
}
