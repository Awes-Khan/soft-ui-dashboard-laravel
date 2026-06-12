<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::table('admins')->insert([
            'id' => 1,
            'name' => 'Aster Admin',
            'email' => 'admin@cmoaihub.com',
            'password' => Hash::make('$ecret#26'),
            'created_at' => now(),
            'updated_at' => now()
        ]);
    }
}

