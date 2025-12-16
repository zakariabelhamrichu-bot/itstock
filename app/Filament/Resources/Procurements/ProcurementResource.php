<?php

namespace App\Filament\Resources\Procurements;

use App\Filament\Resources\Procurements\Pages;
use App\Models\Procurement;
use App\Models\Warehouse;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Support\Icons\Heroicon;
use Filament\Actions\ViewAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Illuminate\Database\Eloquent\Builder;
use BackedEnum;

class ProcurementResource extends Resource
{
    protected static ?string $model = Procurement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $navigationLabel = 'Procurements';

    public static function form(Schema $schema): Schema
    {
        $mainWarehouse = Warehouse::where('is_main', true)->first();

        return $schema
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(255)
                    ->label('Procurement Title'),
                Forms\Components\Repeater::make('items')
                    ->label('Procurement Items')
                    ->schema([
                        Forms\Components\Select::make('category_id')
                            ->label('Category')
                            ->options(\App\Models\Category::pluck('name', 'id'))
                            ->searchable()
                            ->required()
                            ->live()
                            ->afterStateUpdated(function ($state, $set) {
                                $set('name', null); // Reset asset when category changes
                            })
                            ->placeholder('Select a category first'),
                        Forms\Components\Select::make('name')
                            ->label('Asset Name')
                            ->options(function ($get) {
                                $categoryId = $get('category_id');
                                if ($categoryId) {
                                    return \App\Models\Asset::where('category_id', $categoryId)
                                        ->pluck('name', 'name')
                                        ->map(function ($name) {
                                            return $name;
                                        });
                                }
                                return [];
                            })
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(function ($state, $set) {
                                if ($state) {
                                    $asset = \App\Models\Asset::where('name', $state)->first();
                                    if ($asset) {
                                        $set('category_id', $asset->category_id);
                                        $set('existing_quantity', $asset->quantity);
                                        $set('available_quantity', $asset->available_quantity);
                                    }
                                }
                            })
                            ->createOptionForm([
                                Forms\Components\TextInput::make('name')
                                    ->required()
                                    ->maxLength(255)
                                    ->label('Asset Name'),
                                Forms\Components\Select::make('category_id')
                                    ->relationship('category', 'name')
                                    ->required()
                                    ->label('Category'),
                                Forms\Components\TextInput::make('serial_number')
                                    ->maxLength(255)
                                    ->label('Serial Number')
                                    ->rules([
                                        function () {
                                            return function (string $attribute, $value, \Closure $fail) {
                                                if ($value && \App\Models\Asset::where('serial_number', $value)->exists()) {
                                                    $fail('This serial number is already in use.');
                                                }
                                            };
                                        },
                                    ]),
                            ])
                            ->createOptionUsing(function (array $data) use ($mainWarehouse) {
                                $asset = \App\Models\Asset::create([
                                    'name' => $data['name'],
                                    'category_id' => $data['category_id'],
                                    'serial_number' => $data['serial_number'] ?? null,
                                    'quantity' => 0, // Will be set later
                                    'warehouse_id' => $mainWarehouse?->id,
                                    'user_id' => auth()->id(),
                                    'status' => 'in_stock'
                                ]);
                                return $data['name']; // Return the name as the value
                            })
                            ->required()
                            ->placeholder('Select category first, then choose asset'),
                        Forms\Components\TextInput::make('quantity')
                            ->required()
                            ->rules(['integer', 'min:1'])
                            ->default(1)
                            ->label('Quantity to Procure')
                            ->helperText(function ($get) {
                                $existing = $get('existing_quantity');
                                $available = $get('available_quantity');
                                if ($existing !== null) {
                                    return "Currently in stock: {$existing} units (Available: {$available})";
                                }
                                return null;
                            }),
                        Forms\Components\TextInput::make('serial_number')
                            ->maxLength(255)
                            ->label('Serial Number (optional)')
                            ->rules([
                                function () {
                                    return function (string $attribute, $value, \Closure $fail) {
                                        if ($value && \App\Models\Asset::where('serial_number', $value)->exists()) {
                                            $fail('This serial number is already in use.');
                                        }
                                    };
                                },
                            ])
                            ->helperText('Leave empty for bulk items without specific serial numbers'),
                        Forms\Components\Hidden::make('existing_quantity'),
                        Forms\Components\Hidden::make('available_quantity'),
                    ])
                    ->columns(2)
                    ->required()
                    ->minItems(1)
                    ->addActionLabel('Add Another Item'),
                Forms\Components\Select::make('warehouse_id')
                    ->relationship('warehouse', 'name')
                    ->default($mainWarehouse?->id)
                    ->required()
                    ->label('Target Warehouse'),
                Forms\Components\Textarea::make('notes')
                    ->label('Notes'),
                Forms\Components\Select::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'approved' => 'Approved',
                        'rejected' => 'Rejected',
                    ])
                    ->default('pending')
                    ->required(),
                Forms\Components\Select::make('user_id')
                    ->relationship('user', 'name')
                    ->default(auth()->id())
                    ->required()
                    ->label('Requested By'),
                Forms\Components\Select::make('approved_by')
                    ->relationship('approver', 'name')
                    ->label('Approved By'),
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
                    ->label('Warehouse'),
                Tables\Columns\TextColumn::make('user.name')
                    ->sortable()
                    ->label('Requested By'),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'Pending Approval',
                        'approved' => 'Approved',
                        'rejected' => 'Rejected',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('approver.name')
                    ->label('Approved By')
                    ->placeholder('Not Approved'),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->label('Requested At'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'approved' => 'Approved',
                        'rejected' => 'Rejected',
                    ]),
                Tables\Filters\SelectFilter::make('warehouse_id')
                    ->relationship('warehouse', 'name')
                    ->label('Warehouse'),
                Tables\Filters\SelectFilter::make('user_id')
                    ->relationship('user', 'name')
                    ->label('Requested By'),
            ])
            ->actions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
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
            'index' => Pages\ListProcurements::route('/'),
            'create' => Pages\CreateProcurement::route('/create'),
            'view' => Pages\ViewProcurement::route('/{record}'),
            'edit' => Pages\EditProcurement::route('/{record}/edit'),
        ];
    }
}
