<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class DefaultCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $defaults = [
            ['name' => 'Gaji', 'type' => 'income'],
            ['name' => 'Uang Saku', 'type' => 'income'],
            ['name' => 'Makanan', 'type' => 'expense'],
            ['name' => 'Transportasi', 'type' => 'expense'],
            ['name' => 'Hiburan', 'type' => 'expense'],
            ['name' => 'Pendidikan', 'type' => 'expense'],
        ];

        foreach ($defaults as $category) {
            Category::firstOrCreate(
                ['user_id' => null, 'name' => $category['name']],
                ['type' => $category['type']],
            );
        }
    }
}
