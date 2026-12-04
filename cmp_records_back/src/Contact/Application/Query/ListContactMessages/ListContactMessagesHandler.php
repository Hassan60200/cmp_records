<?php

namespace App\Contact\Application\Query\ListContactMessages;

use App\Contact\Application\ReadModel\ContactMessageView;
use App\Contact\Domain\Repository\ContactMessageRepositoryInterface;

final class ListContactMessagesHandler
{
    public function __construct(
        private readonly ContactMessageRepositoryInterface $messages,
    ) {}

    /**
     * Messages du plus récent au plus ancien.
     *
     * @return list<ContactMessageView>
     */
    public function __invoke(ListContactMessagesQuery $query): array
    {
        return array_map(ContactMessageView::fromMessage(...), $this->messages->findAllNewestFirst());
    }
}
