<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\ExpenseCategory;
use App\Models\Expense;

class DefaultDataSeeder extends Seeder
{
    public function run()
    {
        // 1️⃣ Create global default admin user
        $defaultUser = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin',
                'password' => bcrypt('password'), // change this in production
            ]
        );

        // 2️⃣ Create default expense category
        $defaultCategory = ExpenseCategory::firstOrCreate(['name' => 'General']);

        // 3️⃣ Optional: create a default expense
        Expense::firstOrCreate(
            [
                'expense_category_id' => $defaultCategory->id,
                'user_id' => $defaultUser->id,
                'expense_date' => now(),
            ],
            [
                'amount' => 1000,
                'payment_method' => 'Cash',
                'reference_no' => 'REF001',
                'vendor_name' => 'Default Vendor',
                'description' => 'Initial seed expense',
                'status' => true,
            ]
        );
    }
}
