<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RecurringExpense extends Model
{
    use BelongsToTenant;
    use HasFactory;

    protected $fillable = [
        'expense_category_id',
        'amount',
        'payment_method',
        'vendor_name',
        'reference_no',
        'description',
        'start_date',
        'end_date',
        'frequency',
        'status',

    ];
    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];


    public function category()
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    public function expenses()
    {
        return $this->hasMany(Expense::class);
    }

    
}
