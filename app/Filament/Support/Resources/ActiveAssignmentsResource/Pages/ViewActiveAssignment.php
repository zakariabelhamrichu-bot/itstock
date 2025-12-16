<?php

namespace App\Filament\Support\Resources\ActiveAssignmentsResource\Pages;

use App\Filament\Support\Resources\ActiveAssignmentsResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewActiveAssignment extends ViewRecord
{
    protected static string $resource = ActiveAssignmentsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('return')
                ->label('Return Items')
                ->icon('heroicon-o-arrow-path')
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('Return Assigned Items')
                ->modalDescription('Are you sure you want to return these items? This will add them back to available stock.')
                ->modalSubmitActionLabel('Return Items')
                ->form([
                    \Filament\Forms\Components\TextInput::make('return_quantity')
                        ->label('Quantity to Return')
                        ->numeric()
                        ->required()
                        ->min(1)
                        ->max(fn ($record) => $record->quantity)
                        ->default(fn ($record) => $record->quantity),
                    \Filament\Forms\Components\Textarea::make('notes')
                        ->label('Return Notes')
                        ->placeholder('Reason for return...'),
                ])
                ->action(function ($record, array $data) {
                    $returnQty = $data['return_quantity'];

                    // Add back to asset stock
                    $record->asset->increment('quantity', $returnQty);

                    // Update assignment
                    if ($record->quantity == $returnQty) {
                        // Full return - delete assignment
                        $record->delete();
                    } else {
                        // Partial return
                        $record->decrement('quantity', $returnQty);
                    }

                    // Log movement
                    \App\Models\AssetMovement::create([
                        'asset_id' => $record->asset_id,
                        'admin_id' => auth()->id(),
                        'target_user_id' => $record->user_id,
                        'action_type' => 'checkin',
                        'notes' => "Returned {$returnQty} items. " . ($data['notes'] ?? ''),
                    ]);

                    \Filament\Notifications\Notification::make()
                        ->title('Items Returned Successfully')
                        ->body("{$returnQty} items returned to stock.")
                        ->success()
                        ->send();

                    return redirect()->route('filament.support.resources.active-assignments.index');
                }),
        ];
    }
}
