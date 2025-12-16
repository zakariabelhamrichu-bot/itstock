<?php

namespace App\Filament\Sales\Resources\ProcurementResource\Pages;

use App\Filament\Sales\Resources\ProcurementResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewProcurement extends ViewRecord
{
    protected static string $resource = ProcurementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make()
                ->visible(fn () => $this->record->user_id === auth()->id() && $this->record->status === 'pending_approval'),
            Actions\DeleteAction::make()
                ->visible(fn () => $this->record->user_id === auth()->id() && $this->record->status === 'pending_approval'),
        ];
    }
}
