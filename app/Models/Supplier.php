<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    use BelongsToTenant;
    protected $fillable = [
        'name',
        'contact_person',
        'email',
        'phone',
        'address',
    ];

    // Optional: a supplier can have many stock_in entries
    public function stockIns()
    {
        return $this->hasMany(StockIn::class);
    }
}
