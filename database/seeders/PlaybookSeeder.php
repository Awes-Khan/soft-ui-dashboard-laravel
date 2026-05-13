<?php

namespace Database\Seeders;

use App\Models\Playbook;
use Illuminate\Database\Seeder;

class PlaybookSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $sections = [
            [
                'section_key' => 'trust-gap',
                'section_title' => 'The Trust Gap',
                'section_subtitle' => '"Fail fast" is a luxury you can no longer afford.',
                'section_sort_order' => 1,
                'mainImage' => null,
                'is_active'=> true,
                'columns' => json_encode([
                    [
                        'boxes' => [
                            [
                                'id' => 1,
                                'heading' => 'AI strategy Directive',
                                'hasIcon' => true,
                                'icon' => 'Shield',
                                'content' => "In a trust-driven industry, an AI 'hallucination' isn't a tech glitch - it's a brand catastrophe.",
                                'footerText' => 'Are you leading a rapid adoption or a rapid erosion of customer confidence?',
                                'footerClass' => 'purpleText',
                            ],
                            [
                                'id' => 2,
                                'heading' => 'The Insight',
                                'content' => 'Stop managing AI for speed; start governing it for consequences.',
                                'contentClass' => 'bold',
                            ],
                        ],
                    ],
                    [
                        'indicators' => [
                            [
                                'progress' => 49,
                                'text' => 'Cite data privacy and security as one of the primary barriers to AI implementation.',
                            ],
                        ],
                        'source' => 'Survey of 125+ ANA members, including senior marketing leaders and practitioners.',
                    ],
                ]),
            ],
            [
                'section_key' => 'data-talent-bottleneck',
                'section_title' => 'The Data & Talent Bottleneck',
                'section_subtitle' => 'Unifying data is a leap of faith. Is the ROI real?',
                'section_sort_order' => 2,
                'mainImage' => null,
                'is_active'=> true,
                'columns' => json_encode([
                    [
                        'boxes' => [
                            [
                                'id' => 1,
                                'heading' => 'AI strategy Directive',
                                'hasIcon' => true,
                                'icon' => 'Direction',
                                'content' => 'AI is not a panacea for "dirty" data. Training your team on new tools will not fix broken processes.',
                                'footerText' => 'If you have solved both your data and your processes, competitive advantage shifts from information to decisions.',
                                'footerClass' => 'purpleText',
                            ],
                            [
                                'id' => 2,
                                'heading' => 'The Insight',
                                'content' => 'Start investing in algorithmic oversight.',
                                'contentClass' => 'bold',
                            ],
                        ],
                    ],
                    [
                        'heading' => 'Critical Market Indicators',
                        'indicators' => [
                            [
                                'progress' => 55,
                                'text' => 'Plan to use AI for strategic insights, yet most remain "data rich but insight poor."',
                            ],
                            [
                                'progress' => 44,
                                'text' => 'Struggle with insufficient skills, but training on current tools is not enough—we need training for processes that do not exist yet.',
                            ],
                        ],
                        'source' => 'Survey of 125+ ANA members, including senior marketing leaders and practitioners.',
                    ],
                ]),
            ],
            [
                'section_key' => 'force-multiplier',
                'section_title' => 'The Force Multiplier',
                'section_subtitle' => 'Efficiency is the floor. Effectiveness is the ceiling.',
                'section_sort_order' => 3,
                'mainImage' => null,
                'is_active'=> true,
                'columns' => json_encode([
                    [
                        'boxes' => [
                            [
                                'id' => 1,
                                'heading' => 'AI strategy Directive',
                                'hasIcon' => true,
                                'icon' => 'aiBrain',
                                'content' => 'AI can replace a "sea of mathematicians," but it cannot replace a single visionary.',
                                'footerText' => "If your output is indistinguishable from your competitors', you are diluting your brand instead of scaling it.",
                                'footerClass' => 'purpleText',
                            ],
                            [
                                'id' => 2,
                                'heading' => 'The Insight',
                                'content' => 'Use AI to identify gaps in human thinking, not just to fill them.',
                                'contentClass' => 'bold',
                            ],
                        ],
                    ],
                    [
                        'heading' => 'Critical Market Indicators',
                        'indicators' => [
                            [
                                'progress' => 73,
                                'text' => 'See content production—specifically in ideation, atomization, and optimization—as one of the most valuable AI uses.',
                            ],
                        ],
                        'source' => 'Survey of 125+ ANA members, including senior marketing leaders and practitioners.',
                    ],
                ]),
            ],
            [
                'section_key' => 'agentic-future',
                'section_title' => 'The Agentic Future',
                'section_subtitle' => 'From isolated tools to autonomous partners.',
                'section_sort_order' => 4,
                'mainImage' => null,
                'is_active'=> true,
                'columns' => json_encode([
                    [
                        'boxes' => [
                            [
                                'id' => 1,
                                'heading' => 'AI strategy Directive',
                                'hasIcon' => true,
                                'icon' => 'Robo',
                                'content' => 'We are moving toward systems that act within defined boundaries to drive personalization.',
                                'footerText' => "The risk is not that AI will take over; it is that you'll hit a growth ceiling by using 2026 tools with a 2010 mindset.",
                                'footerClass' => 'purpleText',
                            ],
                            [
                                'id' => 2,
                                'heading' => 'The Insight',
                                'content' => 'Move from predictive AI to systems of action that prioritize customer intent over manual operations.',
                                'contentClass' => 'bold',
                            ],
                        ],
                    ],
                    [
                        'heading' => 'Critical Market Indicators',
                        'indicators' => [
                            [
                                'progress' => 56,
                                'text' => 'Expect workflow automation to be one of the next major value drivers.',
                            ],
                        ],
                        'source' => 'Survey of 125+ ANA members, including senior marketing leaders and practitioners.',
                    ],
                ]),
            ],
            [
                'section_key' => 'key-takeaway',
                'section_title' => 'The Key Takeaway',
                'section_subtitle' => 'From Chief Marketing Officer to Chief Orchestrator',
                'section_sort_order' => 5,
                'mainImage' => null,
                'is_active'=> true,
                'columns' => json_encode([
                    [
                        'boxes' => [
                            [
                                'id' => 1,
                                'heading' => 'AI strategy Directive',
                                'hasIcon' => true,
                                'icon' => 'Robo',
                                'content' => 'Your legacy will not be the tools you deployed but the standards you defended.',
                                'footerText' => 'Your role has shifted from Chief Marketing Officer to Chief Orchestrator.',
                                'footerClass' => 'purpleText',
                            ],
                            [
                                'id' => 2,
                                'heading' => 'The Insight',
                                'content' => 'The value you provide the board is no longer how many assets you produced, but the velocity and validity of the system you have built.',
                                'contentClass' => 'bold',
                            ],
                        ],
                    ],
                    [
                        'heading' => 'Critical Market Indicators',
                        'list' => [
                            [
                                'title' => 'Integrity',
                                'text' => 'Does our AI governance protect the brand as fiercely as our legal team?',
                            ],
                            [
                                'title' => 'Utility',
                                'text' => 'Are we solving for the cost of production or the value of the customer?',
                            ],
                            [
                                'title' => 'Vision',
                                'text' => 'Is our AI strategy a roadmap for growth, or just a plan for headcount reduction?',
                            ],
                        ],
                        'source' => 'Survey of 125+ ANA members, including senior marketing leaders and practitioners.',
                    ],
                ]),
            ],
        ];
        foreach ($sections as $section) {
            \App\Models\Playbook::updateOrCreate(
                [
                    'section_key' => $section['section_key'],
                ],
                $section
            );
        }
    }
}
