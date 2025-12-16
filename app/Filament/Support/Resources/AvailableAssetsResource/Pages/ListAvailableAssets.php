<?php

namespace App\Filament\Support\Resources\AvailableAssetsResource\Pages;

use App\Filament\Support\Resources\AvailableAssetsResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListAvailableAssets extends ListRecords
{
    protected static string $resource = AvailableAssetsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            //
        ];
    }
}
