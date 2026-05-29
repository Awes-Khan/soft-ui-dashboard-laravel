<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Playbook;
use App\Models\Section;
use Illuminate\Http\Request;

class PlaybookController extends Controller
{
    public function index(Request $request)
    {
        //fetch playbook main from sections table
        $playbook_main_section = Section::where('name', 'playbook-main')->first();
        $urlFor = function ($path) {
            return media_url($path, 's3');
        };

        $playbooks = Playbook::where('is_active', true)->orderBy('section_sort_order')->get();
        $payload = [];
        foreach ($playbooks as $playbook) {
            $cols = is_string($playbook->columns) ? json_decode($playbook->columns, true) : $playbook->columns;
            $columns = is_array($cols) ? $cols : [];
            $columnPayload = [];
            foreach ($columns as $column) {
                $boxes = [];
                foreach ($column['boxes'] ?? [] as $box) {
                    $boxes[] = [
                        'heading' => $box['heading'] ?? null,
                        'hasIcon' => !empty($box['hasIcon']),
                        'icon'    => $box['icon'] ?? null,
                        'content' => $box['content'] ?? null,
                        'footerText' => $box['footerText'] ?? null,
                        'footerClass' => $box['footerClass'] ?? null,
                    ];
                }

                $indicators = [];
                foreach ($column['indicators'] ?? [] as $indicator) {
                    $indicators[] = [
                        'progress' => $indicator['progress'] ?? null,
                        'text' => $indicator['text'] ?? null,
                    ];
                }

                $listItems = [];
                foreach ($column['list'] ?? [] as $list) {
                    $listItems[] = [
                        'title' => $list['title'] ?? null,
                        'text' => $list['text'] ?? null,
                    ];
                }

                $columnPayload[] = [
                    'heading' => $column['heading'] ?? null,
                    'source' => $column['source'] ?? null,
                    'boxes' => $boxes,
                    'indicators' => $indicators,
                    'list' => $listItems,
                ];
            }

            $payload[] = [
                'id' => $playbook->id ?? null,
                'title' => $playbook->section_title ?? null,
                'subTitle' => $playbook->section_subtitle ?? null,
                'mainImage' => !empty($playbook->mainImage) ? $urlFor($playbook->mainImage) : null,
                'columns' => $columnPayload,
            ];
        }
        $response = [
            'title' => $playbook_main_section->title ?? null,
            'content' => $playbook_main_section->content ?? null,
            'background_image' => !empty($playbook_main_section->background_image) ? $urlFor($playbook_main_section->background_image) : null,
            'background_video' => !empty($playbook_main_section->background_video) ? $urlFor($playbook_main_section->background_video) : null,
            'background_image_mobile' => !empty($playbook_main_section->meta['background_image_mobile']) ? $urlFor($playbook_main_section->meta['background_image_mobile']) : null,
            'background_video_mobile' => !empty($playbook_main_section->meta['background_video_mobile']) ? $urlFor($playbook_main_section->meta['background_video_mobile']) : null,
            'playbook_video' => (!empty($playbook_main_section->meta['playbook_video']) ? $urlFor($playbook_main_section->meta['playbook_video']) : null),
            'sections' => $payload,
        ];

        return response()->json($response);
//        $playbook = Playbook::where('name', 'playbook')->first();
//        $meta = $playbook && is_array($playbook->meta) ? $playbook->meta : [];
//        $sections = isset($meta['sections']) && is_array($meta['sections']) ? $meta['sections'] : [];
//
//        $urlFor = function ($path) {
//            return media_url($path, 's3');
//        };
//
//        $normalizeArray = function ($value) {
//            return is_array($value) ? $value : [];
//        };
//
//        $sortByOrder = function (array $items) {
//            usort($items, function ($a, $b) {
//                $aOrder = isset($a['sort_order']) ? intval($a['sort_order']) : 0;
//                $bOrder = isset($b['sort_order']) ? intval($b['sort_order']) : 0;
//                return $aOrder <=> $bOrder;
//            });
//            return $items;
//        };
//
//        $sections = $sortByOrder($sections);
//        $payload = [];
//
//        foreach ($sections as $sectionRow) {
//            $columns = $normalizeArray($sectionRow['columns'] ?? []);
//            $columns = $sortByOrder($columns);
//
//            $columnPayload = [];
//            foreach ($columns as $column) {
//                $boxes = [];
//                foreach ($normalizeArray($column['boxes'] ?? []) as $box) {
//                    $boxes[] = [
//                        'heading' => $box['heading'] ?? null,
//                        'hasIcon' => !empty($box['hasIcon']),
//                        'icon' => !empty($box['icon']) ? $urlFor($box['icon']) : null,
//                        'content' => $box['content'] ?? null,
//                        'footerText' => $box['footerText'] ?? null,
//                    ];
//                }
//
//                $indicators = [];
//                foreach ($normalizeArray($column['indicators'] ?? []) as $indicator) {
//                    $indicators[] = [
//                        'progress' => $indicator['progress'] ?? null,
//                        'text' => $indicator['text'] ?? null,
//                    ];
//                }
//
//                $listItems = [];
//                foreach ($normalizeArray($column['list'] ?? []) as $item) {
//                    $listItems[] = [
//                        'title' => $item['title'] ?? null,
//                        'text' => $item['text'] ?? null,
//                    ];
//                }
//
//                $columnPayload[] = [
//                    'heading' => $column['heading'] ?? null,
//                    'source' => $column['source'] ?? null,
//                    'boxes' => $boxes,
//                    'indicators' => $indicators,
//                    'list' => $listItems,
//                ];
//            }
//
//            $payload[] = [
//                'id' => $sectionRow['id'] ?? null,
//                'title' => $sectionRow['title'] ?? null,
//                'subTitle' => $sectionRow['subTitle'] ?? null,
//                'mainImage' => !empty($sectionRow['mainImage']) ? $urlFor($sectionRow['mainImage']) : null,
//                'columns' => $columnPayload,
//            ];
//        }
    }
    public function mockAPIData(Request $request){
        $data = [
            'title' => 'title',
            'description' => 'description',
            'image' => null,

            'sections' => [
                [
                    'id' => 'trust-gap',
                    'title' => 'The Trust Gap',
                    'subTitle' => '"Fail fast" is a luxury you can no longer afford.',
                    'mainImage' => 'trust',

                    'columns' => [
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
                    ],
                ],

                [
                    'id' => 'data-talent-bottleneck',
                    'title' => 'The Data & Talent Bottleneck',
                    'subTitle' => 'Unifying data is a leap of faith. Is the ROI real?',
                    'mainImage' => 'data',

                    'columns' => [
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
                    ],
                ],

                [
                    'id' => 'force-multiplier',
                    'title' => 'The Force Multiplier',
                    'subTitle' => 'Efficiency is the floor. Effectiveness is the ceiling.',
                    'mainImage' => 'force',

                    'columns' => [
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
                    ],
                ],

                [
                    'id' => 'agentic-future',
                    'title' => 'The Agentic Future',
                    'subTitle' => 'From isolated tools to autonomous partners.',
                    'mainImage' => 'agentic',

                    'columns' => [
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
                    ],
                ],

                [
                    'id' => 'key-takeaway',
                    'title' => 'The Key Takeaway',
                    'subTitle' => 'From Chief Marketing Officer to Chief Orchestrator',
                    'mainImage' => 'takeaway',

                    'columns' => [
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
                    ],
                ],
            ],
        ];

        return response()->json($data);
    }
}
