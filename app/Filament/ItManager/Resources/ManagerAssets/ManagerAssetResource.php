<?php

namespace App\Filament\ItManager\Resources\ManagerAssets;

use App\Filament\ItManager\Resources\ManagerAssets\Pages\CreateManagerAsset;
use App\Filament\ItManager\Resources\ManagerAssets\Pages\EditManagerAsset;
use App\Filament\ItManager\Resources\ManagerAssets\Pages\ListManagerAssets;
use App\Filament\ItManager\Resources\ManagerAssets\Schemas\ManagerAssetForm;
use App\Filament\ItManager\Resources\ManagerAssets\Tables\ManagerAssetsTable;
use App\Models\Asset;
use App\Models\AssetMovement;
use App\Models\Warehouse;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables;
use Filament\Tables\Table;

class ManagerAssetResource extends Resource
{
    protected static ?string $model = Asset::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return ManagerAssetForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->searchable(),
                Tables\Columns\TextColumn::make('quantity')->label('Total Quantity'),
                Tables\Columns\TextColumn::make('warehouse.name')->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending_approval' => 'gray', // Waiting for manager
                        'in_stock' => 'success',
                        default => 'warning',
                    }),
            ])
            ->actions([
                // --- Button 1: Approve stock coming from sales ---
                Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->visible(fn (Asset $record) => $record->status === 'pending_approval')
                    ->form([
                        \Saade\FilamentAutograph\Forms\Components\SignaturePad::make('signature')
                            ->label('Approval Signature')
                            ->required(),
                    ])
                    ->action(function (Asset $record, array $data) {
                        // Save signature
                        $signature_data = $data['signature'];
                        $image = str_replace('data:image/png;base64,', '', $signature_data);
                        $image = str_replace(' ', '+', $image);
                        $signatureFileName = 'signatures/' . \Illuminate\Support\Str::random(20) . '.png';
                        \Illuminate\Support\Facades\Storage::disk('public')->put($signatureFileName, base64_decode($image));

                        $record->update(['status' => 'in_stock']);
                        AssetMovement::create([
                            'asset_id' => $record->id,
                            'admin_id' => auth()->id(),
                            'action_type' => 'manager_approve',
                            'signature_path' => $signatureFileName,
                            'notes' => 'Approved by IT Manager',
                        ]);
                        // Send notification to technical support that the device is ready
                    }),

                // --- Button 2: Transfer between warehouses ---
                Action::make('transfer')
                    ->label('Transfer')
                    ->icon('heroicon-o-truck')
                    ->visible(fn (Asset $record) => $record->status === 'in_stock')
                    ->form([
                        Select::make('destination_warehouse_id')
                            ->label('To Warehouse')
                            ->options(Warehouse::all()->pluck('name', 'id'))
                            ->required()
                            ->different('warehouse_id'),
                        TextInput::make('quantity_to_transfer')
                            ->label('Quantity Transferred')
                            ->numeric()
                            ->default(1)
                            ->maxValue(fn (Asset $record) => $record->quantity)
                            ->required(),
                        Textarea::make('notes')
                            ->label('Transfer Notes')
                    ])
                    ->action(function (Asset $record, array $data) {
                        $qtyToMove = (int) $data['quantity_to_transfer'];

                        // Option A: Transfer all quantity (full transfer)
                        if ($qtyToMove >= $record->quantity) {
                            $record->update([
                                'warehouse_id' => $data['destination_warehouse_id']
                            ]);
                        }
                        // Option B: Transfer part of the quantity (split)
                        else {
                            // 1. Deduct quantity from current asset
                            $record->decrement('quantity', $qtyToMove);

                            // 2. Check if product exists in new warehouse? To merge
                            $existingInTarget = Asset::where('name', $record->name)
                                ->where('warehouse_id', $data['destination_warehouse_id'])
                                ->where('status', 'in_stock')
                                ->first();

                            if ($existingInTarget) {
                                // Merge quantity
                                $existingInTarget->increment('quantity', $qtyToMove);
                            } else {
                                // Create new record in new warehouse
                                $newAsset = $record->replicate();
                                $newAsset->quantity = $qtyToMove;
                                $newAsset->warehouse_id = $data['destination_warehouse_id'];
                                $newAsset->save();
                            }
                        }

                        // Log movement
                        AssetMovement::create([
                            'asset_id' => $record->id,
                            'admin_id' => auth()->id(),
                            'action_type' => 'transfer_qty',
                            'from_warehouse_id' => $record->warehouse_id,
                            'to_warehouse_id' => $data['destination_warehouse_id'],
                            'notes' => "Transferred quantity: $qtyToMove | " . $data['notes'],
                        ]);

                        // Notification::make()->title('Transfer successful')->success()->send();
                    }),
            ]);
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
            'index' => ListManagerAssets::route('/'),
            'create' => CreateManagerAsset::route('/create'),
            'edit' => EditManagerAsset::route('/{record}/edit'),
        ];
    }
}
