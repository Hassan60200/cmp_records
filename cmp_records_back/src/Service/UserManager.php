<?php

namespace App\Service;

use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;

class UserManager
{
    public function __construct(private readonly UserRepository $userRepository, private readonly EntityManagerInterface $manager)
    {
    }


    public function editUser(int $id, array $data): void
    {
        $user = $this->userRepository->find($id);
        if (!$user) {
            throw new \Exception('User not found');
        }

        if (isset($data['firstName'])) {
            $user->setFirstName($data['firstName']);
        }
        if (isset($data['lastName'])) {
            $user->setLastName($data['lastName']);
        }
        if (isset($data['email'])) {
            $user->setEmail($data['email']);
        }
        if (isset($data['cellPhone'])) {
            $user->setCellPhone($data['cellPhone']);
        }

        $this->manager->persist($user);
        $this->manager->flush();
    }
}
