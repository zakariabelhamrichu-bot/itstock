<?php

namespace App\Filament\Support\Resources;

use App\Filament\Support\Resources\ActiveAssignmentsResource\Pages;
use App\Models\AssetAssignment;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Actions\BulkAction;
use Filament\Notifications\Notification;
use BackedEnum;

class ActiveAssignmentsResource extends Resource
{
    protected static ?string $model = AssetAssignment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $recordTitleAttribute = 'id';

    protected static ?string $navigationLabel = 'Active Assignments';

    protected static ?string $modelLabel = 'Active Assignment';

    protected static ?string $pluralModelLabel = 'Active Assignments';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                // Read-only view
                Forms\Components\TextInput::make('asset.name')
                    ->label('Asset Name')
                    ->disabled(),
                Forms\Components\TextInput::make('user.name')
                    ->label('Assigned To')
                    ->disabled(),
                Forms\Components\TextInput::make('quantity')
                    ->label('Quantity Assigned')
                    ->disabled(),
                Forms\Components\TextInput::make('assigned_at')
                    ->label('Assigned Date')
                    ->disabled(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('asset.name')
                    ->searchable()
                    ->sortable()
                    ->label('Asset Name'),
                Tables\Columns\TextColumn::make('user.name')
                    ->searchable()
                    ->sortable()
                    ->label('Assigned To'),
                Tables\Columns\TextColumn::make('quantity')
                    ->sortable()
                    ->label('Quantity'),
                Tables\Columns\TextColumn::make('assigned_at')
                    ->dateTime()
                    ->sortable()
                    ->label('Assigned Date'),
                Tables\Columns\TextColumn::make('asset.category.name')
                    ->label('Category'),
                Tables\Columns\TextColumn::make('asset.serial_number')
                    ->label('Serial Number')
                    ->searchable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('asset.category')
                    ->relationship('asset.category', 'name')
                    ->label('Category'),
                Tables\Filters\Filter::make('assigned_at')
                    ->form([
                        Forms\Components\DatePicker::make('assigned_from')
                            ->label('Assigned From'),
                        Forms\Components\DatePicker::make('assigned_until')
                            ->label('Assigned Until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['assigned_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('assigned_at', '>=', $date),
                            )
                            ->when(
                                $data['assigned_until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('assigned_at', '<=', $date),
                            );
                    }),
            ])
            ->actions([
                ViewAction::make(),
                Action::make('return')
                    ->label('Return Items')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Return Assigned Items')
                    ->modalDescription('Are you sure you want to return these items? This will add them back to available stock.')
                    ->modalSubmitActionLabel('Return Items')
                    ->form([
                        Forms\Components\TextInput::make('return_quantity')
                            ->label('Quantity to Return')
                            ->numeric()
                            ->required()
                            ->min(1)
                            ->max(fn ($record) => $record->quantity)
                            ->default(fn ($record) => $record->quantity),
                        Forms\Components\Textarea::make('notes')
                            ->label('Return Notes')
                            ->placeholder('Reason for return...'),
                    ])
                    ->action(function (AssetAssignment $record, array $data) {
                        $returnQty = $data['return_quantity'];

                        // Add back to asset stock
                        $record->asset->increment('quantity', $returnQty);

                        // Update assignment
                        if ($record->quantity == $returnQty) {
                            // Full return - delete assignment
                            $record->delete();
                            $finalQty = 0;
                        } else {
                            // Partial return
                            $record->decrement('quantity', $returnQty);
                            $finalQty = $record->quantity - $returnQty;
                        }

                        // Log movement
                        \App\Models\AssetMovement::create([
                            'asset_id' => $record->asset_id,
                            'admin_id' => auth()->id(),
                            'target_user_id' => $record->user_id,
                            'action_type' => 'checkin',
                            'notes' => "Returned {$returnQty} items. " . ($data['notes'] ?? ''),
                        ]);

                        Notification::make()
                            ->title('Items Returned Successfully')
                            ->body("{$returnQty} items returned to stock.")
                            ->success()
                            ->send();
                    }),
            ])
            ->bulkActions([
                BulkAction::make('bulk_return')
                    ->label('Bulk Return')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Bulk Return')
                    ->modalDescription('Return all items from selected assignments.')
                    ->modalSubmitActionLabel('Return All')
                    ->action(function (\Illuminate\Support\Collection $records) {
                        $totalItems = 0;

                        foreach ($records as $record) {
                            $record->asset->increment('quantity', $record->quantity);
                            $totalItems += $record->quantity;

                            // Log movement
                            \App\Models\AssetMovement::create([
                                'asset_id' => $record->asset_id,
                                'admin_id' => auth()->id(),
                                'target_user_id' => $record->user_id,
                                'action_type' => 'checkin',
                                'notes' => "Bulk return - returned {$record->quantity} items",
                            ]);

                            $record->delete();
                        }

                        Notification::make()
                            ->title('Bulk Return Complete')
                            ->body("{$records->count()} assignments returned ({$totalItems} items total).")
                            ->success()
                            ->send();
                    }),
            ])
            ->defaultSort('assigned_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageActiveAssignments::route('/'),
            'view' => Pages\ViewActiveAssignment::route('/{record}'),
        ];
    }

    // Only show assignments that are still active (no returned_at)
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['asset', 'user']);
    }
}
