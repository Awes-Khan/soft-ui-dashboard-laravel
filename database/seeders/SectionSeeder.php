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
        foreach (['landing', 'partnership', 'about', 'interviews', 'insights', 'resources', 'playbook-main', 'interview-main', 'privacy', 'ai-usage', 'cookie'] as $name) {
            Section::firstOrCreate(['name' => $name]);
        }
    }
}
