<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    use BelongsToTenant;
    use HasFactory;

    protected $fillable = [
        'expense_category_id',
        'amount',
        'expense_date',
        'description',
        'user_id',
        'payment_method',
        'vendor_name',
        'reference_no',
        'status',
        'recurring_expense_id',
    ];

    protected $casts = [
        'expense_date' => 'date',
        'status' => 'boolean',
    ];

    public function category() {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    public function user() {
        return $this->belongsTo(User::class);
    }

    public function recurringExpense() {
        return $this->belongsTo(RecurringExpense::class);
    }
}
