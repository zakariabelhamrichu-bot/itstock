<?php

namespace App\Filament\ItManager\Resources;

use App\Filament\ItManager\Resources\ProcurementApprovalsResource\Pages;
use App\Models\Procurement;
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
use Saade\FilamentAutograph\Forms\Components\SignaturePad;

class ProcurementApprovalsResource extends Resource
{
    protected static ?string $model = Procurement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $navigationLabel = 'Procurement Approvals';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                // Read-only form for viewing procurement details
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->label('Procurement Title'),
                Tables\Columns\TextColumn::make('items_count')
                    ->label('Items')
                    ->getStateUsing(fn (Procurement $record) => $record->items ? count($record->items) : 1),
                Tables\Columns\TextColumn::make('total_quantity')
                    ->label('Total Quantity')
                    ->getStateUsing(function (Procurement $record) {
                        if ($record->items) {
                            return collect($record->items)->sum('quantity');
                        }
                        return $record->quantity;
                    }),
                Tables\Columns\TextColumn::make('items_list')
                    ->label('Items')
                    ->limit(50)
                    ->getStateUsing(function (Procurement $record) {
                        if ($record->items) {
                            return collect($record->items)->pluck('name')->join(', ');
                        }
                        return $record->name;
                    }),
                Tables\Columns\TextColumn::make('warehouse.name')
                    ->sortable()
                    ->label('Target Warehouse'),
                Tables\Columns\TextColumn::make('user.name')
                    ->sortable()
                    ->label('Requested By'),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->label('Requested At'),
                Tables\Columns\TextColumn::make('notes')
                    ->limit(50)
                    ->label('Notes'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'approved' => 'Approved',
                        'rejected' => 'Rejected',
                    ])
                    ->default('pending'),
            ])
            ->actions([
                Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Procurement $record) => $record->status === 'pending')
                    ->form([
                        SignaturePad::make('signature')
                            ->label('Manager Signature')
                            ->required(),
                    ])
                    ->modalHeading('Approve Procurement Request')
                    ->modalDescription('Please provide your signature to approve this procurement request. This will create/update the asset in the warehouse and mark the procurement as approved.')
                    ->modalSubmitActionLabel('Approve Request')
                    ->action(function (Procurement $record, array $data) {
                        $record->update(['signature' => $data['signature']]);
                        $assets = $record->approve(); // Calls the approve method in Procurement model

                        $itemsCount = is_array($assets) ? count($assets) : 1;
                        Notification::make()
                            ->title('Procurement Approved')
                            ->body("Procurement '{$record->name}' with {$itemsCount} item(s) has been approved and assets are now available in stock.")
                            ->success()
                            ->send();

                        return $assets;
                    }),

                Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (Procurement $record) => $record->status === 'pending')
                    ->requiresConfirmation()
                    ->modalHeading('Reject Procurement Request')
                    ->modalDescription('Are you sure you want to reject this procurement request? This action cannot be undone.')
                    ->modalSubmitActionLabel('Reject Request')
                    ->form([
                        Forms\Components\Textarea::make('rejection_reason')
                            ->label('Reason for Rejection')
                            ->required(),
                    ])
                    ->action(function (Procurement $record, array $data) {
                        $record->update([
                            'status' => 'rejected',
                            'approved_by' => auth()->id(),
                            'notes' => $record->notes . "\n\nREJECTED: " . $data['rejection_reason'],
                        ]);

                        Notification::make()
                            ->title('Procurement Rejected')
                            ->body("Procurement for '{$record->name}' has been rejected.")
                            ->warning()
                            ->send();
                    }),

                ViewAction::make(),
            ])
            ->bulkActions([
                BulkAction::make('bulk_approve')
                    ->label('Bulk Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Bulk Approve Procurement Requests')
                    ->modalDescription('This will approve all selected procurement requests.')
                    ->modalSubmitActionLabel('Approve All')
                    ->action(function (array $records) {
                        $approved = 0;
                        foreach ($records as $record) {
                            if ($record->status === 'pending') {
                                $record->approve();
                                $approved++;
                            }
                        }

                        Notification::make()
                            ->title('Bulk Approval Complete')
                            ->body("{$approved} procurement request(s) were approved.")
                            ->success()
                            ->send();
                    }),
            ])
            ->defaultSort('created_at', 'desc');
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
            'index' => Pages\ManageProcurementApprovals::route('/'),
        ];
    }

    // Show only pending procurements for IT manager approval
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery();
    }
}
