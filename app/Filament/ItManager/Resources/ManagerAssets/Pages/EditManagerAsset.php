<?php

namespace App\Filament\ItManager\Resources\ManagerAssets\Pages;

use App\Filament\ItManager\Resources\ManagerAssets\ManagerAssetResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditManagerAsset extends EditRecord
{
    protected static string $resource = ManagerAssetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
