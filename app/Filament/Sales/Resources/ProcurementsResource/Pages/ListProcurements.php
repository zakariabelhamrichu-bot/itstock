<?php

namespace App\Filament\Sales\Resources\ProcurementsResource\Pages;

use App\Filament\Sales\Resources\ProcurementsResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListProcurements extends ListRecords
{
    protected static string $resource = ProcurementsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
