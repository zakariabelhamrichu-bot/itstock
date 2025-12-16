<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Warehouse extends Model
{
    protected $guarded = [];

    public function assets()
    {
        return $this->hasMany(Asset::class);
    }

    public function isMain()
    {
        return $this->is_main;
    }
}
