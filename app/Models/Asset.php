<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Asset extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'status' => 'string',
    ];

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function assignments()
    {
        return $this->hasMany(AssetAssignment::class);
    }

    public function movements()
    {
        return $this->hasMany(AssetMovement::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Available quantity (total - assigned)
    public function getAvailableQuantityAttribute()
    {
        return $this->quantity - $this->assignments()->sum('quantity');
    }

    // Total assigned quantity
    public function getAssignedQuantityAttribute()
    {
        return $this->assignments()->sum('quantity');
    }
}
