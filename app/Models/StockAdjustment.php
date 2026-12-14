<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockAdjustment extends Model
{
    use BelongsToTenant;
    use HasFactory;

    protected $fillable = [
        'product_id',
        'system_quantity',
        'actual_quantity',
        'adjusted_quantity',
        'reason',
        'user_id',
        'date',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
