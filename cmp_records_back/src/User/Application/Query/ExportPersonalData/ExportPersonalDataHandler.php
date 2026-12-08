<?php

namespace App\User\Application\Query\ExportPersonalData;

use App\User\Application\ReadModel\PersonalData\PersonalDataExport;
use App\User\Application\ReadModel\PersonalData\PersonalDataReadModelInterface;

/**
 * Export des données personnelles du client connecté (GET /api/me/export).
 */
final class ExportPersonalDataHandler
{
    public function __construct(
        private readonly PersonalDataReadModelInterface $readModel,
    ) {}

    public function __invoke(ExportPersonalDataQuery $query): ?PersonalDataExport
    {
        return $this->readModel->export($query->userId);
    }
}
