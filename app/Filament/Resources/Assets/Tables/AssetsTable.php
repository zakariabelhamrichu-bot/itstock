<?php

namespace App\Filament\Resources\Assets\Tables;

use App\Models\Asset;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\AssetMovement;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Saade\FilamentAutograph\Forms\Components\SignaturePad;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AssetsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Device Name')
                    ->searchable(),
                TextColumn::make('quantity')
                    ->label('Quantity')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('serial_number')
                    ->label('Serial')
                    ->searchable(),
                TextColumn::make('warehouse.name')
                    ->label('Current Location')
                    ->badge()
                    ->color(fn ($record) => $record->warehouse?->is_main ? 'warning' : 'success'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending_approval' => 'gray',
                        'in_stock' => 'info',
                        'deployed' => 'success',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending_approval' => 'Pending Approval',
                        'in_stock' => 'Available in Warehouse',
                        'deployed' => 'Deployed',
                    }),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                // --- Button 0: Add Quantity (Restock) ---
                Action::make('add_stock')
                    ->label('Add Quantity')
                    ->icon('heroicon-o-plus-circle')
                    ->color('success')
                    ->visible(fn (Asset $record) => $record->status === 'in_stock' && auth()->user()->hasAnyRole(['sales_manager', 'it_admin']))
                    ->form([
                        \Filament\Forms\Components\TextInput::make('added_quantity')
                            ->label('New Added Quantity')
                            ->numeric()
                            ->required()
                            ->minValue(1)
                            ->helperText('This quantity will be added to the current balance.'),
                        Textarea::make('notes')
                            ->label('Purchase Invoice Number / Notes')
                            ->required(),
                    ])
                    ->action(function (Asset $record, array $data) {
                        // 1. Increase the quantity in the current record
                        $record->increment('quantity', $data['added_quantity']);

                        // 2. Log the operation in the movements log
                        AssetMovement::create([
                            'asset_id' => $record->id,
                            'admin_id' => auth()->id(),
                            'action_type' => 'restock',
                            'to_warehouse_id' => $record->warehouse_id,
                            'notes' => 'Add quantity: ' . $data['added_quantity'] . ' | ' . $data['notes'],
                        ]);

                        Notification::make()
                            ->title('Inventory updated successfully')
                            ->body("Current balance: {$record->quantity}")
                            ->success()
                            ->send();
                    }),

                // --- Button 1: Approve stock (appears only for pending devices) ---
                Action::make('approve')
                    ->label('IT Approval')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->visible(fn (Asset $record) => auth()->user()->can('approve', $record) && $record->status === 'pending_approval')
                    ->requiresConfirmation()
                    ->action(function (Asset $record) {
                        // Update status
                        $record->update([
                            'status' => 'in_stock',
                        ]);

                        // Log movement
                        AssetMovement::create([
                            'asset_id' => $record->id,
                            'admin_id' => auth()->id(),
                            'action_type' => 'approve_stock',
                            'notes' => 'Stock inspected and approved by IT',
                        ]);

                        Notification::make()
                            ->title('Asset approved successfully')
                            ->success()
                            ->send();
                    }),

                // --- Button 2: Transfer between warehouses (appears only for approved devices) ---
                Action::make('transfer')
                    ->label('Transfer Stock')
                    ->icon('heroicon-o-truck')
                    ->color('warning')
                    ->visible(fn (Asset $record) => auth()->user()->can('transfer', $record) && $record->status === 'in_stock')
                    ->form([
                        Select::make('destination_warehouse_id')
                            ->label('To Warehouse')
                            ->options(Warehouse::all()->pluck('name', 'id'))
                            ->required()
                            ->different('warehouse_id'),
                        \Filament\Forms\Components\TextInput::make('quantity_to_transfer')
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

                        Notification::make()->success()->title('Transfer successful')->send();
                    }),

                // --- Button 3: Checkout (Checkout) ---
                Action::make('checkout')
                    ->label('Checkout')
                    ->icon('heroicon-o-pencil-square')
                    ->color('warning')
                    ->visible(fn (Asset $record) => $record->status === 'in_stock' && auth()->user()->can('checkout', $record))
                    ->form([
                        Select::make('assigned_to')
                            ->label('Employee')
                            ->options(User::role('employee')->pluck('name', 'id'))
                            ->searchable()->required(),
                        \Filament\Forms\Components\TextInput::make('quantity_to_checkout')
                            ->label('Quantity Checked Out')
                            ->numeric()
                            ->default(1)
                            ->maxValue(fn (Asset $record) => $record->quantity)
                            ->required(),
                        SignaturePad::make('signature')
                            ->label('Signature')
                            ->required()->columnSpanFull(),
                    ])
                    ->action(function (Asset $record, array $data) {
                        $qtyOut = (int) $data['quantity_to_checkout'];

                        // 1. Save signature image (as before)
                        $signature_data = $data['signature'];
                        $image = str_replace('data:image/png;base64,', '', $signature_data);
                        $image = str_replace(' ', '+', $image);
                        $filename = 'signatures/' . Str::random(20) . '.png';
                        Storage::disk('public')->put($filename, base64_decode($image));

                        // 2. Deduct quantity from main warehouse (Asset Table)
                        // Here the record remains as is, only the number changes
                        $record->decrement('quantity', $qtyOut);

                        // 3. Create record in assignments table (Assignments Table)
                        // Check if employee has same product before? If yes increase it, if no create new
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

                        // Update data in assignments table
                        $assignment->increment('quantity', $qtyOut);
                        $assignment->update(['signature_path' => $filename]);

                        // 4. Log movement in history (Log)
                        AssetMovement::create([
                            'asset_id' => $record->id,
                            'admin_id' => auth()->id(),
                            'target_user_id' => $data['assigned_to'],
                            'action_type' => 'checkout',
                            'signature_path' => $filename,
                            'notes' => "Checkout quantity: $qtyOut (without duplication in assets)",
                        ]);

                        // 5. Print PDF
                        // ... same PDF code as before ...
                        $pdf = Pdf::loadView('pdf.handover', [
                            'asset' => $record,
                            'user' => User::find($data['assigned_to']),
                            'admin' => auth()->user(),
                            'signature_path' => public_path('storage/' . $filename),
                            'date' => now(),
                        ]);

                        return response()->streamDownload(fn () => print($pdf->output()), 'receipt.pdf');
                    }),

                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
