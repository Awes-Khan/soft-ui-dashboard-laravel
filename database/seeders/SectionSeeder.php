<?php

namespace Database\Seeders;

use App\Models\Section;
use Illuminate\Database\Seeder;

class SectionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        foreach (['hero', 'partnership', 'about', 'insights'] as $name) {
            Section::firstOrCreate(['name' => $name]);
        }
    }
}

