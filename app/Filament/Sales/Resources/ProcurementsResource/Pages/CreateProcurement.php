<?php

namespace App\Filament\Sales\Resources\ProcurementsResource\Pages;

use App\Filament\Sales\Resources\ProcurementsResource;
use App\Models\Warehouse;
use Filament\Resources\Pages\CreateRecord;

class CreateProcurement extends CreateRecord
{
    protected static string $resource = ProcurementsResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $mainWarehouse = Warehouse::where('is_main', true)->first();

        if (!$mainWarehouse) {
            throw new \Exception('Main warehouse not found. Please create a main warehouse first.');
        }

        $data['warehouse_id'] = $mainWarehouse->id;
        $data['user_id'] = auth()->id();

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
