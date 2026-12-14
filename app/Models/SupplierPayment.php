<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class SupplierPayment extends Model
{
    use BelongsToTenant;
    protected $fillable = [
        'supplier_id',
        'amount',
        'payment_method',
        'reference_no',
        'note',
        'payment_date'
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }
}

