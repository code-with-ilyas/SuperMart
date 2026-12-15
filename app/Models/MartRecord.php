<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class MartRecord extends Model
{
    use BelongsToTenant;
    protected $fillable = [
        'year',
        'month',
        'total_sale',
        'total_expense',
        'net_cash',
        'notes',
        'source',
    ];

    protected $casts = [
        'year'          => 'integer',
        'month'         => 'integer',
        'total_sale'    => 'decimal:2',
        'total_expense' => 'decimal:2',
        'net_cash'      => 'decimal:2',
    ];

    /**
     * Month names.
     */
    public static function monthNames(): array
    {
        return [
            1  => ['en' => 'January'],
            2  => ['en' => 'February'],
            3  => ['en' => 'March'],
            4  => ['en' => 'April'],
            5  => ['en' => 'May'],
            6  => ['en' => 'June'],
            7  => ['en' => 'July'],
            8  => ['en' => 'August'],
            9  => ['en' => 'September'],
            10 => ['en' => 'October'],
            11 => ['en' => 'November'],
            12 => ['en' => 'December'],
        ];
    }

    /**
     * Get month name.
     */
    public function getMonthNameAttribute(): string
    {
        $names = self::monthNames();
        return $names[$this->month]['en'] ?? '';
    }

    /**
     * Get display label like "January 2026"
     */
    public function getLabelAttribute(): string
    {
        return $this->month_name . ' ' . $this->year;
    }

    /**
     * Calculate net cash automatically before saving.
     */
    protected static function booted(): void
    {
        static::saving(function ($record) {
            $record->net_cash = ($record->total_sale ?? 0) - ($record->total_expense ?? 0);
        });
    }

    /**
     * Scope: filter by year.
     */
    public function scopeYear($query, $year)
    {
        return $year ? $query->where('year', $year) : $query;
    }

    /**
     * Scope: filter by month.
     */
    public function scopeMonth($query, $month)
    {
        return $month ? $query->where('month', $month) : $query;
    }

    /**
     * Scope: filter by year range.
     */
    public function scopeYearRange($query, $from, $to)
    {
        return $query->whereBetween('year', [$from, $to]);
    }

    /**
     * Scope: search across year and month.
     */
    public function scopeSearch($query, $term)
    {
        if (!$term) return $query;

        return $query->where(function ($q) use ($term) {
            $q->where('year', 'like', "%{$term}%")
              ->orWhere('month', 'like', "%{$term}%")
              ->orWhere('notes', 'like', "%{$term}%");
        });
    }
}