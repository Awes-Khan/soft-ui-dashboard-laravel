<?php

namespace Database\Seeders;

use App\Models\Interview;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Faker\Factory as Faker;

class InterviewsSeeder extends Seeder
{
    public function run(): void
    {
        $faker = Faker::create();

        $samples = [
            [
                'title' => 'AI-Driven Content Strategy',
                'name' => 'Dr. Maya Thompson',
                'designation' => 'Head of AI Marketing, BrightWave',
                'description' => 'How generative models reshape content pipelines at scale.',
            ],
            [
                'title' => 'Conversational AI for Customer Growth',
                'name' => 'Liam O\'Reilly',
                'designation' => 'VP Product, ChatScale',
                'description' => 'Designing bots that convert: measuring value beyond NPS.',
            ],
            [
                'title' => 'Ethical Models in Advertising',
                'name' => 'Aisha Rahman',
                'designation' => 'Director, Responsible AI, AdSight',
                'description' => 'Balancing personalization with fairness and privacy.',
            ],
            [
                'title' => 'AI for Demand Forecasting',
                'name' => 'Carlos Mendes',
                'designation' => 'Head of Data Science, MarketPulse',
                'description' => 'From features to production: survival guide for ML in marketing.',
            ],
            [
                'title' => 'Creative AI in Campaigns',
                'name' => 'Sofia Alvarez',
                'designation' => 'Creative Lead, StudioNova',
                'description' => 'Augmenting creative teams with generative tools.',
            ],
            [
                'title' => 'Personalization at Scale',
                'name' => 'Noah Bennett',
                'designation' => 'CMO, Retailify',
                'description' => 'Operationalizing personalization across channels.',
            ],
            [
                'title' => 'Measurement and ROI for AI',
                'name' => 'Priya Shah',
                'designation' => 'Head of Analytics, MetricLab',
                'description' => 'Attribution frameworks for AI-driven experiments.',
            ],
            [
                'title' => 'Automating Creative Operations',
                'name' => 'Ethan Park',
                'designation' => 'Growth Engineer, AdFlow',
                'description' => 'Workflows and tooling to speed campaign delivery.',
            ],
            [
                'title' => 'Scaling ML Infrastructure',
                'name' => 'Hana Suzuki',
                'designation' => 'Platform Lead, DataGrid',
                'description' => 'Cost-effective MLOps patterns for marketing teams.',
            ],
            [
                'title' => 'Human-in-the-Loop Operations',
                'name' => 'Marcus Green',
                'designation' => 'Lead Researcher, CogentAI',
                'description' => 'Hybrid workflows that blend human expertise with models.',
            ],
        ];

        foreach ($samples as $sample) {
            Interview::create([
                'title' => $sample['title'],
                'name' => $sample['name'],
                'designation' => $sample['designation'],
                'description' => $sample['description'],
                'video_url' => 'https://www.infosys.com/iki/videos.html',
                'thumbnail' => null,
                'slug' => Str::slug($sample['title']) . '-' . $faker->unique()->numberBetween(100, 999),
                'meta' => json_encode([
                    "duration"=> null,
                    "sort_order"=> "",
                    "featured_home"=> false
                ]),
                'is_active' => true,
            ]);
        }
    }
}

