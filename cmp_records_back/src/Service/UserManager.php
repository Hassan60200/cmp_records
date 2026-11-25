<?php

namespace App\Service;

use App\Exception\ValidationFailedException;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class UserManager
{
    private const EDITABLE_FIELDS = ['firstName', 'lastName', 'email', 'cellPhone', 'password'];

    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $manager,
        private readonly ValidatorInterface $validator,
        private readonly PhoneNumberNormalizer $phoneNumberNormalizer,
        private readonly UserPasswordHasherInterface $passwordHasher,
    )
    {
    }

    /**
     * Le contrôle "qui a le droit de modifier ce profil" est fait par le contrôleur.
     *
     * @throws ValidationFailedException si les données sont invalides (message par champ)
     * @throws \InvalidArgumentException si l'utilisateur n'existe pas
     */
    public function editUser(int $id, array $data): void
    {
        $user = $this->userRepository->find($id);
        if (!$user) {
            throw new \InvalidArgumentException('User not found');
        }

        $typeErrors = [];
        foreach (self::EDITABLE_FIELDS as $field) {
            if (isset($data[$field]) && !\is_string($data[$field])) {
                $typeErrors[$field] = 'Ce champ doit être une chaîne de caractères.';
            }
        }
        if ([] !== $typeErrors) {
            throw new ValidationFailedException($typeErrors);
        }

        if (isset($data['firstName'])) {
            $user->setFirstName(trim($data['firstName']));
        }
        if (isset($data['lastName'])) {
            $user->setLastName(trim($data['lastName']));
        }
        if (isset($data['email'])) {
            $user->setEmail(mb_strtolower(trim($data['email'])));
        }
        if (isset($data['cellPhone'])) {
            $user->setCellPhone($this->phoneNumberNormalizer->normalize($data['cellPhone']));
        }
        // Mot de passe : contrôlé et changé seulement s'il est fourni
        $user->setPlainPassword($data['password'] ?? null);

        // Contraintes de l'entité : champs obligatoires, e-mail, unicité, téléphone, longueur du mot de passe
        $violations = $this->validator->validate($user);
        if (\count($violations) > 0) {
            $user->setPlainPassword(null);
            $this->manager->refresh($user);
            throw ValidationFailedException::fromViolations($violations);
        }

        if (null !== $user->getPlainPassword()) {
            $user->setPassword($this->passwordHasher->hashPassword($user, $user->getPlainPassword()));
            $user->setPlainPassword(null);
        }

        $this->manager->flush();
    }
}
