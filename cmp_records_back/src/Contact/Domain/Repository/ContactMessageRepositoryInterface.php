<?php

namespace App\Contact\Domain\Repository;

use App\Contact\Domain\Entity\ContactMessage;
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
}
