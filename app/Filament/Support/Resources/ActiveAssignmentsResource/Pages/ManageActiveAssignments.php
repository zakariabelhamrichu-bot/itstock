<?php

namespace App\Filament\Support\Resources\ActiveAssignmentsResource\Pages;

use App\Filament\Support\Resources\ActiveAssignmentsResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageActiveAssignments extends ManageRecords
{
    protected static string $resource = ActiveAssignmentsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            //
        ];
    }
}
