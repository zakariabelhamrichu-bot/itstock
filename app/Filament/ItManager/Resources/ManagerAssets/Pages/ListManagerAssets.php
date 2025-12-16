<?php

namespace App\Filament\ItManager\Resources\ManagerAssets\Pages;

use App\Filament\ItManager\Resources\ManagerAssets\ManagerAssetResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListManagerAssets extends ListRecords
{
    protected static string $resource = ManagerAssetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
