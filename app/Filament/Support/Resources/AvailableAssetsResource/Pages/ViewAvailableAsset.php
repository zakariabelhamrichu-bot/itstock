<?php

namespace App\Filament\Support\Resources\AvailableAssetsResource\Pages;

use App\Filament\Support\Resources\AvailableAssetsResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewAvailableAsset extends ViewRecord
{
    protected static string $resource = AvailableAssetsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Add checkout action here later
        ];
    }
}
