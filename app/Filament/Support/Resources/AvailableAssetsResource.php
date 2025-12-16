<?php

namespace App\Filament\Support\Resources;

use App\Filament\Support\Resources\AvailableAssetsResource\Pages;
use App\Models\Asset;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Actions\ViewAction;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use BackedEnum;

class AvailableAssetsResource extends Resource
{
    protected static ?string $model = Asset::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $navigationLabel = 'Available Assets';

    protected static ?string $modelLabel = 'Available Asset';

    protected static ?string $pluralModelLabel = 'Available Assets';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                // Read-only view
                Forms\Components\TextInput::make('name')
                    ->label('Asset Name')
                    ->disabled(),
                Forms\Components\TextInput::make('quantity')
                    ->label('Available Quantity')
                    ->disabled(),
                Forms\Components\Select::make('status')
                    ->options([
                        'in_stock' => 'In Stock',
                        'in_repair' => 'In Repair',
                    ])
                    ->disabled(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->label('Asset Name'),
                Tables\Columns\TextColumn::make('quantity')
                    ->sortable()
                    ->label('Available Qty'),
                Tables\Columns\TextColumn::make('serial_number')
                    ->searchable()
                    ->label('Serial Number'),
                Tables\Columns\TextColumn::make('category.name')
                    ->sortable()
                    ->searchable()
                    ->label('Category'),
                Tables\Columns\TextColumn::make('warehouse.name')
                    ->sortable()
                    ->searchable()
                    ->label('Warehouse'),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'in_stock' => 'success',
                        'in_repair' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'in_stock' => 'Available',
                        'in_repair' => 'In Repair',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->label('Last Updated'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->relationship('category', 'name')
                    ->label('Category'),
                Tables\Filters\SelectFilter::make('warehouse')
                    ->relationship('warehouse', 'name')
                    ->label('Warehouse'),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'in_stock' => 'Available',
                        'in_repair' => 'In Repair',
                    ])
                    ->default('in_stock'),
            ])
            ->actions([
                ViewAction::make(),
                Action::make('checkout')
                    ->label('Checkout to User')
                    ->icon('heroicon-o-arrow-right-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Checkout Asset')
                    ->modalDescription('Assign this asset to a user')
                    ->modalSubmitActionLabel('Checkout Asset')
                    ->form([
                        \Filament\Forms\Components\Select::make('assigned_to')
                            ->label('Assign To User')
                            ->options(\App\Models\User::all()->pluck('name', 'id'))
                            ->required()
                            ->searchable(),
                        \Filament\Forms\Components\TextInput::make('quantity_to_checkout')
                            ->label('Quantity to Assign')
                            ->numeric()
                            ->required()
                            ->min(1)
                            ->max(fn (Asset $record) => $record->quantity)
                            ->default(1),
                        \Filament\Forms\Components\SignaturePad::make('signature')
                            ->label('User Signature')
                            ->required()
                            ->columnSpanFull(),
                    ])
                    ->action(function (Asset $record, array $data) {
                        $qtyOut = (int) $data['quantity_to_checkout'];

                        // 1. Save signature
                        $signature_data = $data['signature'];
                        $image = str_replace('data:image/png;base64,', '', $signature_data);
                        $image = str_replace(' ', '+', $image);
                        $filename = 'signatures/' . \Illuminate\Support\Str::random(20) . '.png';
                        \Illuminate\Support\Facades\Storage::disk('public')->put($filename, base64_decode($image));

                        // 2. Decrement asset stock
                        $record->decrement('quantity', $qtyOut);

                        // 3. Create assignment
                        $assignment = \App\Models\AssetAssignment::firstOrCreate(
                            [
                                'asset_id' => $record->id,
                                'user_id' => $data['assigned_to'],
                            ],
                            [
                                'quantity' => 0,
                                'assigned_at' => now(),
                            ]
                        );

                        $assignment->increment('quantity', $qtyOut);
                        $assignment->update(['signature_path' => $filename]);

                        // 4. Log movement
                        \App\Models\AssetMovement::create([
                            'asset_id' => $record->id,
                            'admin_id' => auth()->id(),
                            'target_user_id' => $data['assigned_to'],
                            'action_type' => 'checkout',
                            'signature_path' => $filename,
                            'notes' => "Checkout {$qtyOut} items",
                        ]);

                        // 5. Generate PDF
                        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.handover', [
                            'asset' => $record,
                            'user' => \App\Models\User::find($data['assigned_to']),
                            'admin' => auth()->user(),
                            'signature_path' => public_path('storage/' . $filename),
                            'date' => now(),
                        ]);

                        \Filament\Notifications\Notification::make()
                            ->title('Checkout Successful')
                            ->body("{$qtyOut} items assigned successfully. Download the receipt.")
                            ->success()
                            ->send();

                        return response()->streamDownload(fn () => print($pdf->output()), 'checkout_receipt.pdf');
                    }),
            ])
            ->bulkActions([
                //
            ])
            ->defaultSort('updated_at', 'desc');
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
            'index' => Pages\ListAvailableAssets::route('/'),
            'view' => Pages\ViewAvailableAsset::route('/{record}'),
        ];
    }

    // Only show assets that are in stock or in repair
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereIn('status', ['in_stock', 'in_repair'])
            ->where('quantity', '>', 0);
    }
}
