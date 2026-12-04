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
     * The names are randomized every run but the login information is consistent
     */
    public function run(): void
    {
        //create 2 agents
        //emails copied from a factory fake()->unique()->safeEmail() call
        $agt_emails = [
            'reece56@example.org',
            'davion.ryan@example.net'
        ];
        foreach($agt_emails as $email){
            User::factory()->create([
                'email' => $email,
                'user_type_id' => 1,
            ]);
        }

        //create 5 requesters
        //emails copied from a factory fake()->unique()->safeEmail() call
        $req_emails = [
            'vicente.rolfson@example.org',
            'raina.homenick@example.org',
            'nadia29@example.org',
            'oschimmel@example.net',
            'morar.alanna@example.org',
        ];
        foreach($req_emails as $email){
            User::factory()->create([
                'email' => $email,
                'user_type_id' => 2,
            ]);
        }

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
        DB::table('state')->insertOrIgnore([
            ['state_id' => 1, 'state_name' => 'New'],
            ['state_id' => 2, 'state_name' => 'In Progress'],
            ['state_id' => 3, 'state_name' => 'On Hold'],
            ['state_id' => 4, 'state_name' => 'Resolved'],
            ['state_id' => 5, 'state_name' => 'Closed'],
        ]);
    }
}
