<?php

namespace App\Exception;

use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Données utilisateur refusées par le validateur. Porte un message par champ,
 * renvoyé tel quel au client (messages en français définis sur les contraintes).
 */
final class ValidationFailedException extends \InvalidArgumentException
{
    /** Noms internes -> noms des champs de l'API */
    private const FIELD_ALIASES = ['plainPassword' => 'password'];

    /**
     * @param array<string, string> $errors champ => message
     */
    public function __construct(private readonly array $errors)
    {
        parent::__construct((string) (reset($errors) ?: 'Les données envoyées sont invalides.'));
    }

    public static function fromViolations(ConstraintViolationListInterface $violations): self
    {
        $errors = [];
        foreach ($violations as $violation) {
            $field = self::FIELD_ALIASES[$violation->getPropertyPath()] ?? $violation->getPropertyPath();
            // Un seul message par champ : le premier
            $errors[$field] ??= (string) $violation->getMessage();
        }

        return new self($errors);
    }

    /**
     * @return array<string, string>
     */
    public function getErrors(): array
    {
        return $this->errors;
    }
}
