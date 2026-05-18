<?php

namespace App\Service;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\User\UserProviderInterface;
use Exception;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class AuthManager
{
    private $userProvider;
    private $passwordEncoder;
    private $JWTManager;

    public function __construct(UserProviderInterface                        $userProvider, UserPasswordHasherInterface $passwordEncoder,
                                JWTTokenManagerInterface                     $JWTManager,
                                private readonly EntityManagerInterface      $manager,
                                private readonly UserPasswordHasherInterface $passwordHasher,
                                private readonly EmailNotificationManager    $emailNotificationManager,
                                private readonly UserRepository              $userRepository,
                                private readonly ValidatorInterface          $validator,

    )
    {
        $this->userProvider = $userProvider;
        $this->passwordEncoder = $passwordEncoder;
        $this->JWTManager = $JWTManager;
    }


    public function login($username, $password): string
    {
        $user = $this->userProvider->loadUserByIdentifier($username);
        if (!$user || !$this->passwordEncoder->isPasswordValid($user, $password)) {
            throw new AuthenticationException('Invalid credentials.');
        }

        return $this->JWTManager->create($user);
    }

    public function logout()
    {
        throw new \LogicException('This method can be blank - it will be intercepted by the logout key on your firewall.');
    }

    public function registration(array $data): JsonResponse
    {
        $user = new User();
        $user->setLastName($data['lastName'])
            ->setFirstName($data['firstName'])
            ->setPassword($this->passwordHasher->hashPassword($user, $data['password']))
            ->setRoles(['ROLE_CUSTOMER'])
            ->setCellPhone($data['cellPhone'])
            ->setEmail($data['email']);
        if ($this->emailExists($data['email'])) {
            throw new Exception('L\'adresse e-mail est déjà utilisée.');
        }
        $this->manager->persist($user);
        $this->manager->flush();
        return new JsonResponse($user, 200);
    }

    private function emailExists(string $email): bool
    {
        $existingUser = $this->manager->getRepository(User::class)->findOneBy(['email' => $email]);

        return $existingUser !== null;
    }

    public function forgotPassword(string $email): JsonResponse
    {
        $user = $this->userRepository->findOneBy(['email' => $email]);

        if (!$user) {
            return new JsonResponse(['message' => 'User not found'], 404);
        }
        // Générer un token sécurisé
        $resetToken = bin2hex(random_bytes(32));
        $resetTokenExpiresAt = new \DateTimeImmutable('+1 hour');

        $user->setResetToken($resetToken)
            ->setResetTokenExpireAt($resetTokenExpiresAt);

        $this->manager->persist($user);
        $this->manager->flush();

        $this->emailNotificationManager->forgotPassword($user, $resetToken);
        return new JsonResponse(['message' => 'Password reset link sent to your email'], 200);
    }

    public function resetPassword(string $token, string $newPassword)
    {
        $user = $this->userRepository->findOneBy(['resetToken' => $token]);

        if (!$user || !$user->getResetTokenExpireAt() || $user->getResetTokenExpireAt() < new \DateTimeImmutable()) {
            return false;
        }

        // Hasher le nouveau mot de passe
        $hashedPassword = $this->passwordHasher->hashPassword($user, $newPassword);
        $user->setPassword($hashedPassword);

        // Supprimer le token de réinitialisation
        $user->setResetToken(null);
        $user->setResetTokenExpireAt(null);

        $this->manager->persist($user);
        $this->manager->flush();

        $this->emailNotificationManager->successResetPassword($user);
        return true;
    }

    /**
     * Vérifie si un token est valide
     */
    public function isTokenValid(string $token): bool
    {
        $user = $this->userRepository->findOneBy(['resetToken' => $token]);

        return $user &&
            $user->getResetTokenExpiresAt() &&
            $user->getResetTokenExpiresAt() > new \DateTimeImmutable();
    }
}
