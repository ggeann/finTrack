<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(['email' => 'admin@example.com'], ['name' => 'Admin Demo', 'password' => Hash::make('password123'), 'role' => 'admin']);
        $user = User::updateOrCreate(['email' => 'user@example.com'], ['name' => 'User Demo', 'password' => Hash::make('password123'), 'role' => 'user']);
        $defaults = [
            ['name' => 'Gaji', 'type' => 'income'], ['name' => 'Uang Saku', 'type' => 'income'],
            ['name' => 'Makanan', 'type' => 'expense'], ['name' => 'Transportasi', 'type' => 'expense'],
            ['name' => 'Hiburan', 'type' => 'expense'], ['name' => 'Pendidikan', 'type' => 'expense'],
        ];
        foreach ($defaults as $item) {
            $category = Category::firstOrCreate(['user_id' => null, 'name' => $item['name']], ['type' => $item['type']]);
            if ($item['name'] === 'Gaji') {
                Transaction::firstOrCreate(['user_id' => $user->id, 'category_id' => $category->id, 'description' => 'Gaji bulanan'], ['amount' => 7500000, 'transaction_date' => now()->startOfMonth()]);
            }
            if ($item['name'] === 'Makanan') {
                Transaction::firstOrCreate(['user_id' => $user->id, 'category_id' => $category->id, 'description' => 'Belanja kebutuhan makan'], ['amount' => 350000, 'transaction_date' => now()->subDays(2)]);
            }
        }
    }
}
