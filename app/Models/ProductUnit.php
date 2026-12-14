<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class ProductUnit extends Model
{
    use BelongsToTenant;
    protected $fillable = [
        'name',
        'short',
        'conversion_factor',
        'status',
    ];

    public function products()
    {
        return $this->hasMany(Product::class, 'unit_id');
    }
}
