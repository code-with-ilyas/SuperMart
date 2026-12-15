<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class SupplierPurchase extends Model
{
    use BelongsToTenant;
    protected $fillable = [
        'supplier_id',
        'invoice_no',
        'purchase_date',
        'subtotal',
        'discount',
        'tax',
        'shipping_cost',
        'total_amount',
        'grand_total',
        'total_profit',
        'payment_status',
        'payment_method',
        'status',
        'received_date',
        'notes'
    ];

    protected $casts = [
        'purchase_date' => 'date',
        'received_date' => 'date',
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'tax' => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'total_profit' => 'decimal:2'
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items()
    {
        return $this->hasMany(SupplierPurchaseItem::class);
    }

    /**
     * Stock is added to inventory only when the goods are physically
     * received. Pending/approved purchases are orders on paper — they
     * count toward purchase due but must not make stock sellable.
     */
    public function isReceived(): bool
    {
        return $this->status === 'received';
    }

    // ✅ Accessors
    public function getFormattedSubtotalAttribute()
    {
        return 'Rs ' . number_format($this->subtotal, 2);
    }

    public function getFormattedTotalAttribute()
    {
        return 'Rs ' . number_format($this->total_amount, 2);
    }

    public function getFormattedGrandTotalAttribute()
    {
        return 'Rs ' . number_format($this->grand_total, 2);
    }

    public function getFormattedProfitAttribute()
    {
        return 'Rs ' . number_format($this->total_profit, 2);
    }

    // ✅ Status Badge
    public function getStatusBadgeAttribute()
    {
        $badges = [
            'pending' => 'bg-yellow-500/20 text-yellow-400 border-yellow-500/20',
            'approved' => 'bg-blue-500/20 text-blue-400 border-blue-500/20',
            'received' => 'bg-green-500/20 text-green-400 border-green-500/20',
            'cancelled' => 'bg-red-500/20 text-red-400 border-red-500/20',
        ];
        
        $badge = $badges[$this->status] ?? 'bg-slate-500/20 text-slate-400 border-slate-500/20';
        return '<span class="px-2.5 py-1 text-xs font-semibold rounded-full border ' . $badge . '">' . ucfirst($this->status) . '</span>';
    }

    // ✅ Payment Status Badge
    public function getPaymentStatusBadgeAttribute()
    {
        $badges = [
            'paid' => 'bg-green-500/20 text-green-400 border-green-500/20',
            'unpaid' => 'bg-red-500/20 text-red-400 border-red-500/20',
            'partial' => 'bg-yellow-500/20 text-yellow-400 border-yellow-500/20',
        ];
        
        $badge = $badges[$this->payment_status] ?? 'bg-slate-500/20 text-slate-400 border-slate-500/20';
        return '<span class="px-2.5 py-1 text-xs font-semibold rounded-full border ' . $badge . '">' . ucfirst($this->payment_status) . '</span>';
    }

    // ✅ Boot method to generate invoice number
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($purchase) {
            if (empty($purchase->invoice_no)) {
                $lastPurchase = self::latest()->first();
                $nextNumber = $lastPurchase ? intval(substr($lastPurchase->invoice_no, 3)) + 1 : 1;
                $purchase->invoice_no = 'INV' . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
            }
        });
    }
}