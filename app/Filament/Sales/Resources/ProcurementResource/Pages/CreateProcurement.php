<?php

namespace App\Filament\Sales\Resources\ProcurementResource\Pages;

use App\Filament\Sales\Resources\ProcurementResource;
use App\Models\Asset;
use App\Models\AssetMovement;
use App\Models\Warehouse;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\DB;

class CreateProcurement extends CreateRecord
{
    protected static string $resource = ProcurementResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $mainWarehouse = Warehouse::where('is_main', true)->first();

        if (!$mainWarehouse) {
            throw new \Exception('Main warehouse not found.');
        }

        $data['warehouse_id'] = $mainWarehouse->id;
        $data['status'] = 'pending_approval';
        $data['user_id'] = auth()->id();

        return $data;
    }

    protected function afterCreate(): void
    {
        $mainWarehouse = Warehouse::where('is_main', true)->first();

        if (!$mainWarehouse) {
            return;
        }

        $asset = $this->record;
        $assetName = $asset->name;
        $newQuantity = $asset->quantity;

        // Check if an asset with the same name already exists in the main warehouse with pending_approval status
        $existingAsset = Asset::where('name', $assetName)
            ->where('warehouse_id', $mainWarehouse->id)
            ->where('status', 'pending_approval')
            ->first();

        if ($existingAsset && $existingAsset->id !== $asset->id) {
            // Smart merge logic: increment quantity on existing asset instead of creating new record
            $existingAsset->increment('quantity', $newQuantity);

            // Delete the newly created duplicate asset
            $asset->delete();

            // Update the record reference to point to the merged asset
            $this->record = $existingAsset;

            // Log the merge action
            AssetMovement::create([
                'asset_id' => $existingAsset->id,
                'admin_id' => auth()->id(),
                'action_type' => 'merge_procurement',
                'notes' => "Merged procurement: added {$newQuantity} units to existing pending procurement.",
            ]);

            // Navigate to the merged record
            $this->redirect($this->getResource()::getUrl('view', ['record' => $existingAsset]));
        } else {
            // Normal procurement creation - log as new purchase
            AssetMovement::create([
                'asset_id' => $asset->id,
                'admin_id' => auth()->id(),
                'action_type' => 'procurement_created',
                'notes' => "New procurement created: {$newQuantity} units.",
            ]);
        }
    }
}
