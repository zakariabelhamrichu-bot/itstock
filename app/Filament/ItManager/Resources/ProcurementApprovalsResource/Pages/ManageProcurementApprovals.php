<?php

namespace App\Filament\ItManager\Resources\ProcurementApprovalsResource\Pages;

use App\Filament\ItManager\Resources\ProcurementApprovalsResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageProcurementApprovals extends ManageRecords
{
    protected static string $resource = ProcurementApprovalsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // No create action - procurements are created by sales managers
        ];
    }
}
