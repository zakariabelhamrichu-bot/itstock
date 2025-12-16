<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Procurement extends Model
{
    protected $fillable = [
        'name',
        'quantity',
        'serial_number',
        'category_id',
        'warehouse_id',
        'user_id',
        'approved_by',
        'status',
        'notes',
        'signature',
        'items'
    ];

    protected $casts = [
        'status' => 'string',
        'items' => 'array',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by', 'id');
    }

    // Method to approve and create/update assets
    public function approve()
    {
        $this->update([
            'status' => 'approved',
            'approved_by' => auth()->id()
        ]);

        $createdAssets = [];

        if ($this->items && is_array($this->items)) {
            // Handle multiple items
            foreach ($this->items as $item) {
                $existingAsset = Asset::where('name', $item['name'])
                    ->where('warehouse_id', $this->warehouse_id)
                    ->where('category_id', $item['category_id'])
                    ->first();

                if ($existingAsset) {
                    // Asset exists - increment quantity
                    $existingAsset->increment('quantity', $item['quantity']);

                    // Update serial number if provided
                    if (!empty($item['serial_number'])) {
                        $existingAsset->update(['serial_number' => $item['serial_number']]);
                    }

                    // Log movement
                    AssetMovement::create([
                        'asset_id' => $existingAsset->id,
                        'admin_id' => auth()->id(),
                        'action_type' => 'restock_from_procurement',
                        'notes' => "Restocked {$item['quantity']} units of '{$item['name']}' from approved procurement",
                    ]);

                    $createdAssets[] = $existingAsset;
                } else {
                    // This shouldn't happen since assets are created in the form, but fallback
                    $asset = Asset::create([
                        'name' => $item['name'],
                        'quantity' => $item['quantity'],
                        'serial_number' => $item['serial_number'] ?? null,
                        'category_id' => $item['category_id'],
                        'warehouse_id' => $this->warehouse_id,
                        'user_id' => $this->user_id,
                        'status' => 'in_stock'
                    ]);

                    // Log movement
                    AssetMovement::create([
                        'asset_id' => $asset->id,
                        'admin_id' => auth()->id(),
                        'action_type' => 'asset_from_procurement',
                        'notes' => "New asset '{$item['name']}' created from approved procurement",
                    ]);

                    $createdAssets[] = $asset;
                }
            }
        } else {
            // Backward compatibility: handle single item
            $existingAsset = Asset::where('name', $this->name)
                ->where('warehouse_id', $this->warehouse_id)
                ->where('category_id', $this->category_id)
                ->first();

            if ($existingAsset) {
                // Asset exists - increment quantity
                $existingAsset->increment('quantity', $this->quantity);

                // Log movement
                AssetMovement::create([
                    'asset_id' => $existingAsset->id,
                    'admin_id' => auth()->id(),
                    'action_type' => 'restock_from_procurement',
                    'notes' => "Restocked {$this->quantity} units from approved procurement",
                ]);

                $createdAssets[] = $existingAsset;
            } else {
                // Create new asset
                $asset = Asset::create([
                    'name' => $this->name,
                    'quantity' => $this->quantity,
                    'serial_number' => $this->serial_number,
                    'category_id' => $this->category_id,
                    'warehouse_id' => $this->warehouse_id,
                    'user_id' => $this->user_id,
                    'status' => 'in_stock'
                ]);

                // Log movement
                AssetMovement::create([
                    'asset_id' => $asset->id,
                    'admin_id' => auth()->id(),
                    'action_type' => 'asset_from_procurement',
                    'notes' => "New asset created from approved procurement",
                ]);

                $createdAssets[] = $asset;
            }
        }

        return $createdAssets;
    }
}
