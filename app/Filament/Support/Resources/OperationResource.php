<?php

namespace App\Filament\Support\Resources;

use App\Filament\Support\Resources\OperationResource\Pages;
use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AssetMovement;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Actions\EditAction;
use Filament\Actions\ActionGroup;

class OperationResource extends Resource
{
    protected static ?string $model = Asset::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('quantity')
                    ->required()
                    ->integer()
                    ->min(1),
                Forms\Components\Select::make('warehouse_id')
                    ->relationship('warehouse', 'name')
                    ->required(),
                Forms\Components\Select::make('category_id')
                    ->relationship('category', 'name')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable(),
                Tables\Columns\TextColumn::make('serial_number')
                    ->searchable(),
                Tables\Columns\TextColumn::make('available_quantity')
                    ->label('Available Qty'),
                Tables\Columns\TextColumn::make('warehouse.name')
                    ->sortable(),
                Tables\Columns\TextColumn::make('category.name')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('warehouse')
                    ->relationship('warehouse', 'name'),
                Tables\Filters\SelectFilter::make('category')
                    ->relationship('category', 'name'),
            ])
            ->actions([
                Action::make('checkout')
                    ->label('Checkout')
                    ->icon('heroicon-o-arrow-right')
                    ->color('success')
                    ->visible(fn (Asset $record) => $record->available_quantity > 0)
                    ->form([
                        Forms\Components\Select::make('user_id')
                            ->label('Employee')
                            ->relationship('users', 'name')
                            ->searchable()
                            ->required(),
                        Forms\Components\TextInput::make('quantity')
                            ->label('Quantity')
                            ->numeric()
                            ->integer()
                            ->min(1)
                            ->maxValue(fn (Asset $record) => $record->available_quantity)
                            ->required(),
                        \Saade\FilamentAutograph\Forms\Components\SignaturePad::make('signature')
                            ->label('Signature')
                            ->required(),
                    ])
                    ->action(function (array $data, Asset $record) {
                        // Decrement asset quantity
                        $record->decrement('quantity', $data['quantity']);

                        // Save signature
                        $signatureFileName = 'signatures/' . uniqid() . '.png';
                        $signaturePath = storage_path('app/public/' . $signatureFileName);

                        // Ensure directory exists
                        if (!file_exists(dirname($signaturePath))) {
                            mkdir(dirname($signaturePath), 0755, true);
                        }

                        // Save signature image
                        $data['signature']->save($signaturePath);

                        // Create assignment
                        $assignment = AssetAssignment::create([
                            'asset_id' => $record->id,
                            'user_id' => $data['user_id'],
                            'quantity' => $data['quantity'],
                            'signature_path' => $signatureFileName,
                            'assigned_at' => now(),
                        ]);

                        // Log movement
                        AssetMovement::create([
                            'asset_id' => $record->id,
                            'admin_id' => auth()->id(),
                            'target_user_id' => $data['user_id'],
                            'action_type' => 'checkout',
                            'signature_path' => $signatureFileName,
                            'notes' => "Checked out {$data['quantity']} units to " . $assignment->user->name,
                        ]);

                        // Generate PDF
                        $pdf = Pdf::loadView('pdf.handover', [
                            'asset' => $record,
                            'assignment' => $assignment,
                            'user' => $assignment->user,
                            'admin' => auth()->user(),
                            'signaturePath' => $signatureFileName,
                        ]);

                        // Return PDF download response
                        return response()->streamDownload(function () use ($pdf) {
                            echo $pdf->output();
                        }, 'handover_receipt_' . $assignment->id . '.pdf', [
                            'Content-Type' => 'application/pdf',
                        ]);
                    }),
                    ActionGroup::make([
                        ViewAction::make(),
                        EditAction::make(),
                    ]),
            ])
            ->bulkActions([
                //
            ])
            ->defaultSort('name');
    }

    public static function getRelations(): array
    {
        return [
            \App\Filament\Resources\Assets\RelationManagers\AssignmentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOperations::route('/'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('status', 'in_stock');
    }
}
