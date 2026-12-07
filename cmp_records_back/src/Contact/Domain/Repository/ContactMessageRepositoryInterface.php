<?php

namespace App\Contact\Domain\Repository;

use App\Contact\Domain\Entity\ContactMessage;
use App\Contact\Domain\ValueObject\SenderEmail;
use Symfony\Component\Uid\Uuid;

interface ContactMessageRepositoryInterface
{
    public function save(ContactMessage $message): void;

    public function findById(Uuid $id): ?ContactMessage;

    /**
     * Tous les messages, du plus récent au plus ancien.
     *
     * @return list<ContactMessage>
     */
    public function findAllNewestFirst(): array;

    /**
     * Messages envoyés depuis cette adresse, comparée sans tenir compte de la casse.
     *
     * @return list<ContactMessage>
     */
    public function findBySenderEmail(SenderEmail $email): array;

    /**
     * Suppression physique (effacement des données personnelles de l'expéditeur).
     */
    public function remove(ContactMessage $message): void;
}
