<?php

namespace App\Service;

use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class UserManager
{
    private const EDITABLE_FIELDS = ['firstName', 'lastName', 'email', 'cellPhone'];

    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $manager,
        private readonly ValidatorInterface $validator,
    )
    {
    }

    /**
     * Le contrôle "qui a le droit de modifier ce profil" est fait par le contrôleur.
     *
     * @throws \InvalidArgumentException si l'utilisateur n'existe pas ou si les données sont invalides
     */
    public function editUser(int $id, array $data): void
    {
        $user = $this->userRepository->find($id);
        if (!$user) {
            throw new \InvalidArgumentException('User not found');
        }

        foreach (self::EDITABLE_FIELDS as $field) {
            if (isset($data[$field]) && !\is_string($data[$field])) {
                throw new \InvalidArgumentException(sprintf('"%s" must be a string.', $field));
            }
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
            $user->setCellPhone(trim($data['cellPhone']));
        }

        // Applique les contraintes de l'entité : format de l'e-mail, unicité (UniqueEntity)
        $violations = $this->validator->validate($user);
        if (\count($violations) > 0) {
            $this->manager->refresh($user);
            throw new \InvalidArgumentException($violations->get(0)->getMessage());
        }
        if (mb_strlen((string) $user->getCellPhone()) > 10) {
            $this->manager->refresh($user);
            throw new \InvalidArgumentException('"cellPhone" must be at most 10 characters.');
        }

        $this->manager->flush();
    }
}
