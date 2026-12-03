<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()->create([
            'user_type_id' => 1,
        ]);

        User::factory()->create([
            'user_type_id' => 2,
        ]);
        DB::table('category')->insertOrIgnore([
            ['category_id' => 1, 'category_name' => 'Hardware'],
            ['category_id' => 2, 'category_name' => 'Software'],
            ['category_id' => 3, 'category_name' => 'Account and Access'],
            ['category_id' => 4, 'category_name' => 'Network'],
            ['category_id' => 5, 'category_name' => 'Other'],
        ]);
        DB::table('priority')->insertOrIgnore([
            ['priority_id' => 1, 'priority_name' => 'Low'],
            ['priority_id' => 2, 'priority_name' => 'Medium'],
            ['priority_id' => 3, 'priority_name' => 'High'],
        ]);
    }
}
