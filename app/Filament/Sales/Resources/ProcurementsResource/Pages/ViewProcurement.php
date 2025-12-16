<?php

namespace App\Filament\Sales\Resources\ProcurementsResource\Pages;

use App\Filament\Sales\Resources\ProcurementsResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewProcurement extends ViewRecord
{
    protected static string $resource = ProcurementsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make()
                ->visible(fn () => $this->record->status === 'pending' && $this->record->user_id === auth()->id()),
        ];
    }
}
