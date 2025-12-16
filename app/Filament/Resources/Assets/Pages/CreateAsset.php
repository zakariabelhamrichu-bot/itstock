<?php

namespace App\Filament\Resources\Assets\Pages;

use App\Filament\Resources\Assets\AssetResource;
use Filament\Resources\Pages\CreateRecord;

class CreateAsset extends CreateRecord
{
    protected static string $resource = AssetResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // 1. Find the main warehouse (Make sure you created at least one warehouse and enabled the is_main option)
        $mainWarehouse = \App\Models\Warehouse::where('is_main', true)->first();

        if (!$mainWarehouse) {
            // Protection in case of forgetting to create a main warehouse
            throw new \Exception('A main warehouse (Main Warehouse) must be defined first in the system.');
        }

        // 2. Force data to default values
        $data['warehouse_id'] = $mainWarehouse->id;
        $data['status'] = 'pending_approval'; // Pending

        return $data;
    }

    protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model
    {
        // Determine main warehouse
        $mainWarehouse = \App\Models\Warehouse::where('is_main', true)->first();

        // Check if product already exists in main warehouse
        $existingAsset = \App\Models\Asset::where('name', $data['name'])
            ->where('warehouse_id', $mainWarehouse->id)
            ->where('status', 'in_stock') // or pending_approval
            ->first();

        if ($existingAsset) {
            // Product exists - merge quantities
            $existingAsset->increment('quantity', $data['quantity']);

            // Log movement
            \App\Models\AssetMovement::create([
                'asset_id' => $existingAsset->id,
                'admin_id' => auth()->id(),
                'action_type' => 'restock_merge',
                'to_warehouse_id' => $mainWarehouse->id,
                'notes' => 'Automatically merged with existing stock upon addition',
            ]);

            // Show notification
            \Filament\Notifications\Notification::make()
                ->title('Quantity merged')
                ->body("Product '{$data['name']}' already exists. Quantity added to current balance.")
                ->warning()
                ->send();

            return $existingAsset;
        }

        // Product is new - create normally
        return parent::handleRecordCreation($data);
    }

    // After creation, we log the movement in the log
    protected function afterCreate(): void
    {
        $record = $this->record;

        \App\Models\AssetMovement::create([
            'asset_id' => $record->id,
            'admin_id' => auth()->id(), // Current user (Sales Manager)
            'action_type' => 'purchase_entry', // Purchase entry
            'to_warehouse_id' => $record->warehouse_id,
            'notes' => 'Added by purchases pending approval',
        ]);
    }
}
