<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Section;
use App\Models\Interview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class HomepageController extends Controller
{
    /**
     * Return an aggregated homepage payload optimized for the frontend.
     * Response is cached for performance.
     */
    public function index(Request $request)
    {
        // cache key / ttl (seconds)
        $cacheKey = 'homepage:v1';
        $ttl = 300; // 5 minutes

        $payload = Cache::remember($cacheKey, $ttl, function () {
            // load sections we care about
            $names = ['landing', 'partnership', 'about', 'insights', 'interviews', 'resources'];
            $sections = Section::whereIn('name', $names)->get()->keyBy('name');

            // helper to resolve public URLs for stored files
            $urlFor = function ($path) {
                return media_url($path, 's3');
            };

            // HERO / landing
            $landing = $sections->get('landing');
            $hero = null;
            if ($landing) {
                $meta = is_array($landing->meta) ? $landing->meta : [];
                $hero = [
                    'title' => $landing->title,
                    'content' => $landing->content,
                    'image' => $urlFor($landing->background_image),
                    'video' => $urlFor($landing->background_video ?? ($meta['video_url'] ?? null)),
                    'image_mobile' => $urlFor($meta['background_image_mobile'] ?? null),
                    'video_mobile' => $urlFor($meta['background_video_mobile'] ?? null),
                    'search_placeholder' => $meta['search_placeholder'] ?? null,
                ];
            }

            // PARTNERSHIP
            $part = $sections->get('partnership');
            $partnership = null;
            if ($part) {
                $meta = is_array($part->meta) ? $part->meta : [];
                $partnership = [
                    'title' => $part->title,
                    'content' => $part->content,
                    'image' => $urlFor($part->background_image),
                    'video' => $urlFor($part->background_video ?? ($meta['video_url'] ?? null)),
                    'video_mobile' => $urlFor($meta['background_video_mobile'] ?? null),
                    'image_mobile' => $urlFor($meta['background_image_mobile'] ?? null),
                    'end_image' => $urlFor($meta['end_image'] ?? null),
                ];
            }

            // ABOUT
            $aboutSec = $sections->get('about');
            $about = null;
            if ($aboutSec) {
                $meta = is_array($aboutSec->meta) ? $aboutSec->meta : [];
                $about = [
                    'title' => $aboutSec->title,
                    'content' => $aboutSec->content,
                    'image' => $urlFor($aboutSec->background_image),
                    'image_mobile' => $urlFor($meta['background_image_mobile'] ?? null),
                ];
            }

            // INSIGHTS
            $ins = $sections->get('insights');
            $insights = null;
            if ($ins) {
                $meta = is_array($ins->meta) ? $ins->meta : [];
                $cards = [];
                if (!empty($meta['cards']) && is_array($meta['cards'])) {
                    foreach ($meta['cards'] as $c) {
                        $cards[] = [
                            'value' => $c['value'] ?? null,
                            'text' => $c['text'] ?? null,
                        ];
                    }
                }
                $insights = [
                    'title' => $ins->title,
                    'content' => $ins->content,
                    'background_video' => $ins->background_video ? $urlFor($ins->background_video) : null,
                    'background_video_mobile' => $urlFor($meta['background_video_mobile'] ?? null),
                    'cards_title' => $meta['cards_title'] ?? null,
                    'cards' => $cards,
                    'cta' => $meta['cta'] ?? null,
                ];
            }

            // INTERVIEWS - header + featured top 7
            $iv = $sections->get('interviews');
            $interviews = [
                'header' => null,
                'featured' => [],
            ];
            if ($iv) {
                $meta = is_array($iv->meta) ? $iv->meta : [];
                $interviews['header'] = [
                    'title' => $iv->title,
                    'content' => $iv->content,
                    'cta_text' => $meta['cta_text'] ?? null,
                    'cta_url' => $meta['cta_url'] ?? null,
                    'image' => $urlFor($iv->background_image ?? null),
                    'image_mobile' => $urlFor($meta['background_image_mobile'] ?? null),
                ];

                $featuredIds = [];
                if (!empty($meta['featured_interviews']) && is_array($meta['featured_interviews'])) {
                    $featuredIds = array_values(array_filter(array_map('intval', $meta['featured_interviews'])));
                    $max = isset($meta['max_featured_interviews']) ? intval($meta['max_featured_interviews']) : 7;
                    $max = $max > 0 ? $max : 7;
                    $featuredIds = array_slice($featuredIds, 0, $max);
                }

                if (!empty($featuredIds)) {
                    $items = Interview::whereIn('id', $featuredIds)
                        ->where('is_active', true)
                        ->get()
                        ->keyBy('id');

                    // Build list preserving selection but allow sorting by per-interview featured_order
                    $buffer = [];
                    foreach ($featuredIds as $pos => $id) {
                        if (! $items->has($id)) continue;
                        $it = $items->get($id);
                        $metaIt = is_array($it->meta) ? $it->meta : [];
                        $order = isset($metaIt['featured_order']) ? intval($metaIt['featured_order']) : PHP_INT_MAX;

                        $thumb = $it->thumbnail ?? null;
                        $thumb = media_url($thumb, 's3');

                        $vertical = $metaIt['vertical_thumbnail'] ?? null;
                        $vertical = media_url($vertical, 's3');

                        $video = $it->video_url ?? null;
                        $video = media_url($video, 's3');

                        $buffer[] = [
                            'order' => $order,
                            'pos' => $pos,
                            'data' => [
                                'id' => $it->id,
                                'title' => $it->title,
                                'slug' => $it->slug,
                                'name' => $it->name,
                                'designation' => $it->designation,
                                'description' => $it->description,
                                'thumbnail' => $thumb,
                                'vertical_thumbnail' => $vertical,
                                'video_url' => $video,
                                // expose featured/order metadata for frontend
                                'featured_order' => $order === PHP_INT_MAX ? null : $order,
                            ],
                        ];
                    }

                    // sort by order asc, then original position asc
                    usort($buffer, function ($a, $b) {
                        if ($a['order'] === $b['order']) return $a['pos'] <=> $b['pos'];
                        return $a['order'] <=> $b['order'];
                    });

                    foreach ($buffer as $row) {
                        $interviews['featured'][] = $row['data'];
                    }
                }
            }

            // RESOURCES
            $rs = $sections->get('resources');
            $resources = null;
            if ($rs) {
                $meta = is_array($rs->meta) ? $rs->meta : [];
                $cards = [];
                if (!empty($meta['cards']) && is_array($meta['cards'])) {
                    foreach ($meta['cards'] as $c) {
                        $cards[] = [
                            'title' => $c['title'] ?? null,
                            'description' => $c['description'] ?? null,
                            'background' => $urlFor($c['background'] ?? null),
                            'url' => $c['url'] ?? null,
                        ];
                    }
                }

                $resources = [
                    'title' => $rs->title,
                    'content' => $rs->content,
                    'background_video' => $ins->background_video ? $urlFor($ins->background_video) : null,
                    'background_video_mobile' => $urlFor($meta['background_video_mobile'] ?? null),
                    'button_text' => $meta['cta']['button_text'] ?? null,
                    'button_url' => $meta['cta']['button_url'] ?? null,
                    'image' => $urlFor($rs->background_image),
                    'cards' => $cards,
                ];
            }

            return [
                'landing' => $hero,
                'partnership' => $partnership,
                'about' => $about,
                'insights' => $insights,
                'interviews' => $interviews,
                'resources' => $resources,
            ];
        });

        $response = [
            'data' => $payload,
            'meta' => [
                'cached_at' => now()->toDateTimeString(),
            ],
        ];

        return response()->json($response);
    }
}

