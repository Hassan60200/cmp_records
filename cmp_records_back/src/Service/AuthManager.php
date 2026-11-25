<?php

namespace App\Service;

use App\Entity\User;
use App\Exception\ValidationFailedException;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\User\UserProviderInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class AuthManager
{
    private const REGISTRATION_FIELDS = ['firstName', 'lastName', 'email', 'cellPhone', 'password'];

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
                                private readonly PhoneNumberNormalizer       $phoneNumberNormalizer,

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

    /**
     * @throws ValidationFailedException si une donnée est absente ou invalide (dont e-mail déjà utilisé)
     */
    public function registration(array $data): JsonResponse
    {
        $typeErrors = [];
        foreach (self::REGISTRATION_FIELDS as $field) {
            if (isset($data[$field]) && !\is_string($data[$field])) {
                $typeErrors[$field] = 'Ce champ doit être une chaîne de caractères.';
            }
        }
        if ([] !== $typeErrors) {
            throw new ValidationFailedException($typeErrors);
        }

        // Champs absents : laissés à null, signalés par les contraintes NotBlank de l'entité
        $user = (new User())->setRoles(['ROLE_CUSTOMER']);
        if (isset($data['lastName'])) {
            $user->setLastName(trim($data['lastName']));
        }
        if (isset($data['firstName'])) {
            $user->setFirstName(trim($data['firstName']));
        }
        if (isset($data['email'])) {
            $user->setEmail(mb_strtolower(trim($data['email'])));
        }
        if (isset($data['cellPhone'])) {
            $user->setCellPhone($this->phoneNumberNormalizer->normalize($data['cellPhone']));
        }
        $user->setPlainPassword($data['password'] ?? null);

        // Contraintes de l'entité (dont unicité de l'e-mail) + mot de passe obligatoire (groupe "registration")
        $violations = $this->validator->validate($user, null, ['Default', 'registration']);
        if (\count($violations) > 0) {
            throw ValidationFailedException::fromViolations($violations);
        }

        $user->setPassword($this->passwordHasher->hashPassword($user, $user->getPlainPassword()));
        $user->setPlainPassword(null);

        $this->manager->persist($user);
        $this->manager->flush();
        return new JsonResponse($user, 200);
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
            $user->getResetTokenExpireAt() &&
            $user->getResetTokenExpireAt() > new \DateTimeImmutable();
    }
}
