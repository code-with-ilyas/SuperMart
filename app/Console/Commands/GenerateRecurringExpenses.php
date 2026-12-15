<?php

namespace App\Console\Commands;

use App\Models\Expense;
use App\Models\RecurringExpense;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;

class GenerateRecurringExpenses extends Command
{
    protected $signature = 'expenses:generate-recurring {--date= : Generate occurrences up to this date (YYYY-MM-DD)}';

    protected $description = 'Generate due expense entries from active recurring expenses';

    public function handle(): int
    {
        $upTo = $this->option('date')
            ? Carbon::parse($this->option('date'))->startOfDay()
            : now()->startOfDay();

        $created = 0;
        $skipped = 0;

        $recurrings = RecurringExpense::withoutGlobalScope('tenant')
            ->where('status', true)
            ->whereDate('start_date', '<=', $upTo)
            ->get();

        foreach ($recurrings as $recurring) {
            $userId = $this->expenseUserId((int) $recurring->tenant_id);
            if (! $userId) {
                $skipped++;
                continue;
            }

            foreach ($this->occurrences($recurring, $upTo) as $date) {
                $exists = Expense::withoutGlobalScope('tenant')
                    ->where('recurring_expense_id', $recurring->id)
                    ->whereDate('expense_date', $date)
                    ->exists();

                if ($exists) {
                    continue;
                }

                $expense = new Expense();
                $expense->forceFill([
                    'tenant_id' => $recurring->tenant_id,
                    'branch_id' => $recurring->branch_id,
                    'expense_category_id' => $recurring->expense_category_id,
                    'amount' => $recurring->amount,
                    'expense_date' => $date->format('Y-m-d'),
                    'description' => $recurring->description,
                    'user_id' => $userId,
                    'payment_method' => $recurring->payment_method,
                    'vendor_name' => $recurring->vendor_name,
                    'reference_no' => $recurring->reference_no,
                    'status' => true,
                    'recurring_expense_id' => $recurring->id,
                ])->save();

                $created++;
            }
        }

        $this->info("Recurring expenses generated: {$created}" . ($skipped ? " (skipped {$skipped} without a tenant user)" : ''));

        return self::SUCCESS;
    }

    /** @return list<Carbon> */
    private function occurrences(RecurringExpense $recurring, Carbon $upTo): array
    {
        $start = Carbon::parse($recurring->start_date)->startOfDay();
        $end = $recurring->end_date ? Carbon::parse($recurring->end_date)->startOfDay() : null;
        $limit = $end && $end->lt($upTo) ? $end : $upTo;

        $dates = [];
        $cursor = $start->copy();
        $guard = 0;

        while ($cursor->lte($limit) && $guard < 10000) {
            $dates[] = $cursor->copy();
            $cursor = match ($recurring->frequency) {
                'daily' => $cursor->copy()->addDay(),
                'weekly' => $cursor->copy()->addWeek(),
                'yearly' => $cursor->copy()->addYearNoOverflow(),
                default => $cursor->copy()->addMonthNoOverflow(),
            };
            $guard++;
        }

        return $dates;
    }

    private function expenseUserId(int $tenantId): ?int
    {
        $users = User::where('tenant_id', $tenantId)->orderBy('id')->get();
        $admin = $users->first(fn (User $user) => $user->isAdmin());

        return $admin?->id ?? $users->first()?->id;
    }
}
