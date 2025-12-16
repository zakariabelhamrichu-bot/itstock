<?php

namespace App\Filament\Support\Resources\OperationResource\Pages;

use App\Filament\Support\Resources\OperationResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListOperations extends ListRecords
{
    protected static string $resource = OperationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            //
        ];
    }
}
