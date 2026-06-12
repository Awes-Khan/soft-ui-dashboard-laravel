<?php

namespace Database\Seeders;

use App\Models\Interview;
use Illuminate\Database\Seeder;

class InterviewsSeeder extends Seeder
{
    public function run(): void
    {
        $records = [
            [
                'id' => 1,
                'title' => 'AI Redefines the Future of Talent at LHH',
                'name' => 'Melanie Siewart',
                'slug' => 'the-sampletitle',
                'designation' => 'Chief Marketing Officer at LHH',
                'description' => 'The DescriptionEmpowering workforce transformation through AI-driven reskilling, fair governance, and efficient workflow modernization.',
                'video_url' => 'https://www.infosys.com/iki/videos.html',
                'thumbnail' => 'interviews/HPLRT0ocfeFz2ZJ2K2ncEoJ8DBAgplc83Be5dgr8.png',
                'meta' => '{"duration": null, "sort_order": "1", "featured_home": false, "vertical_thumbnail": "interviews/dUgIgY1qywrok2XPeBBYQ5Rqy2WfFp4FEyNpLJ6i.png"}',
                'is_active' => true,
            ],
            [
                'id' => 2,
                'title' => 'Agile Marketing in Disruptive Markets',
                'name' => 'Amy Summ',
                'slug' => 'the-title2',
                'designation' => 'Chief Marketing Officer at LHH',
                'description' => 'Strategies for maintaining brand relevance and speed-to-market in rapidly evolving industries.',
                'video_url' => 'https://www.infosys.com/iki/videos/ai-redefines-future-talent.html',
                'thumbnail' => 'interviews/443NC001RqBqvPmjBl7SGP9mhN4DJbKIeGo4N5AN.png',
                'meta' => '{"duration": null, "sort_order": "2", "featured_home": false, "vertical_thumbnail": "interviews/E10eeE6FNtDTRr7sVpkYll95zuKwJmpkgzuUGe6X.png"}',
                'is_active' => true,
            ],
            [
                'id' => 3,
                'title' => 'Data Ethics in Modern Marketing',
                'name' => 'Kyall Mai',
                'slug' => 'data-ethics-in-modern-marketing',
                'designation' => 'Chief Marketing Officer at LHH',
                'description' => 'Building a brand culture that prioritizes consumer privacy without sacrificing growth or innovation.',
                'video_url' => null,
                'thumbnail' => 'interviews/i6SVB524KEHrym1LDb7A1A7xEEVko91sN5HuP9Yt.png',
                'meta' => '{"duration": null, "sort_order": "3", "featured_home": false, "vertical_thumbnail": "interviews/DY6oKHH96gdJnu93Kk9eFcUpn66qI7jdv3CtsSRi.png"}',
                'is_active' => true,
            ],
            [
                'id' => 4,
                'title' => 'The Power of Generative AI for Global Teams',
                'name' => 'Melanie Huet',
                'slug' => 'the-power-of-generative-ai-for-global-teams',
                'designation' => 'Chief Marketing Officer at LHH',
                'description' => 'Delving into the practical applications of Gen AI for large organizations, covering strategy, implementation, and future trends.',
                'video_url' => null,
                'thumbnail' => 'interviews/gitpm6eME95Ktdesi0EPJGdFWOoM27bk1vYUwcXK.png',
                'meta' => '{"duration": null, "sort_order": "4", "featured_home": false, "vertical_thumbnail": "interviews/22YoF5QuuDlB2sTI1kPI5Obrx6bDGOQ45hM4hChp.png"}',
                'is_active' => true,
            ],
            [
                'id' => 5,
                'title' => 'Empowering Workforce Transformation',
                'name' => 'Kaydee Marcinek',
                'slug' => 'empowering-workforce-transformation',
                'designation' => 'Chief Marketing Officer at LHH',
                'description' => 'Kaydee Marcinek discusses scaling marketing strategies from local to global markets while maintaining brand integrity and customer connection.',
                'video_url' => null,
                'thumbnail' => 'interviews/C8eGdQ6lCb4jv7cBJ7bgIPABxuLgiQuFzaNZsSXG.png',
                'meta' => '{"duration": null, "sort_order": "5", "featured_home": false, "vertical_thumbnail": "interviews/4rBwogPE1k7mv3KbW0J273FEy2gTWMCRojEFDA97.png"}',
                'is_active' => true,
            ],
            [
                'id' => 6,
                'title' => 'AI-Driven Content Strategy',
                'name' => 'Dr. Maya Thompson',
                'slug' => 'ai-driven-content-strategy-607',
                'designation' => 'Head of AI Marketing, BrightWave',
                'description' => 'How generative models reshape content pipelines at scale.',
                'video_url' => 'https://www.infosys.com/iki/videos.html',
                'thumbnail' => 'interviews/SeDH8cWwd9yWoj8LifzzTpEGk6PHuj3OTtJcg26m.png',
                'meta' => '{"duration": null, "sort_order": "8", "featured_home": true, "featured_order": 1, "vertical_thumbnail": "interviews/BQ1mMH7yD0Ugqsdx4j1zDSR6ITAl4pKbD9Y8hXCd.png"}',
                'is_active' => true,
            ],
            [
                'id' => 7,
                'title' => 'Conversational AI for Customer Growth',
                'name' => "Liam O'Reilly",
                'slug' => 'conversational-ai-for-customer-growth-396',
                'designation' => 'VP Product, ChatScale',
                'description' => 'Designing bots that convert: measuring value beyond NPS.',
                'video_url' => 'https://www.infosys.com/iki/videos.html',
                'thumbnail' => null,
                'meta' => '{"duration": null, "sort_order": "10", "featured_home": "1", "featured_order": 5}',
                'is_active' => true,
            ],
        ];

        foreach ($records as $record) {
            Interview::updateOrCreate(
                ['id' => $record['id']],
                $record
            );
        }
    }
}
