<?php

namespace App\User\Application\Command\DeleteOwnAccount;

use App\Shared\Application\Port\DomainEventPublisherInterface;
use App\User\Application\Port\ContactMessagesInterface;
use App\User\Application\Port\CustomerBookingsInterface;
use App\User\Application\Port\PasswordHasherInterface;
use App\User\Domain\Exception\AccountDeletedException;
use App\User\Domain\Exception\AdminAccountDeletionForbiddenException;
use App\User\Domain\Exception\InvalidCurrentPasswordException;
use App\User\Domain\Exception\UserNotFoundException;
use App\User\Domain\Repository\UserRepositoryInterface;

/**
 * Suppression de son compte par le client connecté (DELETE /api/me), mot de passe exigé.
 *
 * Orchestration explicite, dans cet ordre (l'ordre compte, d'où un cas d'usage plutôt qu'une réaction
 * à l'événement UserAccountDeleted, publié une fois l'adresse déjà effacée) :
 * 1. réservations à venir annulées par le contexte Booking (créneaux libérés), e-mail de confirmation
 *    envoyé à l'adresse réelle, encore présente ;
 * 2. messages de contact envoyés depuis cette adresse effacés (contexte Contact) ;
 * 3. compte anonymisé (User::deleteAccount), enregistré, puis UserAccountDeleted publié.
 *
 * Pas de transaction englobante (chaque contexte enregistre ses agrégats) : si une étape échoue, le compte
 * reste actif et la demande peut être rejouée sans effet de bord en double (réservations déjà annulées
 * ignorées, messages déjà effacés absents).
 */
final class DeleteOwnAccountHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly PasswordHasherInterface $hasher,
        private readonly CustomerBookingsInterface $bookings,
        private readonly ContactMessagesInterface $contactMessages,
        private readonly DomainEventPublisherInterface $events,
    ) {}

    /**
     * @throws UserNotFoundException
     * @throws AccountDeletedException
     * @throws AdminAccountDeletionForbiddenException
     * @throws InvalidCurrentPasswordException si le mot de passe est incorrect
     */
    public function __invoke(DeleteOwnAccountCommand $command): void
    {
        $user = $this->users->findById($command->userId) ?? throw new UserNotFoundException();
        $user->assertCanBeDeleted();
        $hash = $user->getPasswordHash();
        if (null === $hash || !$this->hasher->verify($hash, $command->password)) {
            throw new InvalidCurrentPasswordException();
        }

        $this->bookings->cancelUpcomingBookingsOfDeletedAccount($command->userId);
        $this->contactMessages->eraseMessagesSentFrom($user->getEmail());

        $user->deleteAccount(new \DateTimeImmutable());
        $this->users->save($user);
        $this->events->publish(...$user->releaseEvents());
    }
}
