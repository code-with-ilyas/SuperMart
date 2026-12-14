<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockDisposal extends Model
{
    use BelongsToTenant;
    protected $fillable = [
        'stock_batch_id', 'product_id', 'quantity', 'loss_value',
        'reason', 'notes', 'disposed_by', 'disposed_at',
    ];

    protected $casts = [
        'disposed_at' => 'datetime',
        'quantity'    => 'decimal:2',
        'loss_value'  => 'decimal:2',
    ];

    public function batch(): BelongsTo   { return $this->belongsTo(StockBatch::class, 'stock_batch_id'); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function user(): BelongsTo    { return $this->belongsTo(User::class, 'disposed_by'); }
}