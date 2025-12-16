<?php

namespace App\Filament\Resources\Assets\RelationManagers;

use App\Models\AssetMovement;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class AssignmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'assignments';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('user.name')
            ->columns([
                Tables\Columns\TextColumn::make('user.name')->label('Employee'),
                Tables\Columns\TextColumn::make('quantity')->label('Quantity in Possession'),
                Tables\Columns\TextColumn::make('assigned_at')->date()->label('Receipt Date'),
                Tables\Columns\ImageColumn::make('signature_path')->label('Signature'),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                // Prevent manual creation (because we use the checkout button)
            ])
            ->recordActions([
                // Return button
                Action::make('return_stock')
                    ->label('Return to Warehouse')
                    ->icon('heroicon-o-arrow-path')
                    ->requiresConfirmation()
                    ->form([
                         Forms\Components\TextInput::make('qty_return')
                            ->label('Quantity Returned')
                            ->numeric()
                            ->default(1)
                            ->maxValue(fn ($record) => $record->quantity) // Cannot return more than taken
                            ->required()
                    ])
                    ->action(function ($record, array $data) {
                        $qty = $data['qty_return'];

                        // 1. Increase original asset stock
                        $record->asset->increment('quantity', $qty);

                        // 2. Decrease employee assignment
                        if ($record->quantity == $qty) {
                            $record->delete(); // Return everything, delete the record
                        } else {
                            $record->decrement('quantity', $qty); // Return part
                        }

                        // Log movement
                        AssetMovement::create([
                            'asset_id' => $record->asset_id,
                            'admin_id' => auth()->id(),
                            'action_type' => 'checkin',
                            'notes' => "Return quantity $qty from employee",
                        ]);
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
