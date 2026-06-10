<?php

namespace App\Http\Controllers;

use App\Models\Section;
use App\Models\Interview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class PageController extends Controller
{
    public function edit($name)
    {
        $section = Section::firstOrCreate(['name' => $name]);
        // prefer admin.playbooks.*, admin.policies.*, then admin.sections.*, admin.interviews.*, then fallback
        if (View::exists("admin.playbooks.$name")) {
            $view = "admin.playbooks.$name";
        } elseif (View::exists("admin.policies.$name")) {
            $view = "admin.policies.$name";
        } elseif (View::exists("admin.sections.$name")) {
            $view = "admin.sections.$name";
        }elseif (View::exists("admin.interviews.$name")) {
            $view = "admin.interviews.$name";
        } else {
            $view = 'admin.sections.edit';
        }

        // If editing the interviews section, also load all interviews so blade can map selections
        if ($name === 'interviews') {
            $interviews = Interview::orderBy('created_at', 'desc')->get();
            return view($view, compact('section', 'name', 'interviews'));
        }

        // If editing the interviews main hero section, render the interviews.main view if present
        if ($name === 'interview-main') {
            return view($view, compact('section', 'name'));
        }

        return view($view, compact('section', 'name'));
    }

    public function update(Request $request, $name)
    {
        // validate incoming data first
        $validated = $request->validate($this->rules());

        // get or create the section row
        $section = Section::firstOrCreate(['name' => $name]);

        // update title/content only when provided
        if ($request->exists('title')) {
            $section->title = $validated['title'] ?? null;
        }
        if ($request->exists('content')) {
            $section->content = $validated['content'] ?? null;
        }

        // start with existing meta (so we don't accidentally wipe stored values like image paths)
        $meta = is_array($section->meta) ? $section->meta : [];

        // merge incoming validated meta carefully
        // - merge top-level keys normally
        // - for 'cards' (numeric array) merge per-index so existing card background paths are preserved
        if (!empty($validated['meta'])) {
            $validatedMeta = $validated['meta'];

            // extract cards if present so we can merge them per-index
            $cardsProvided = false;
            $validatedCards = [];
            if (array_key_exists('cards', $validatedMeta) && is_array($validatedMeta['cards'])) {
                $cardsProvided = true;
                $validatedCards = $validatedMeta['cards'];
                unset($validatedMeta['cards']);
            }

            // merge non-cards meta keys
            if (!empty($validatedMeta)) {
                $meta = array_merge($meta, $validatedMeta);
            }

            // merge cards per index, preserving existing keys (like 'background') when not provided
            foreach ($validatedCards as $i => $cardVals) {
                if (!isset($meta['cards']) || !is_array($meta['cards'])) {
                    $meta['cards'] = [];
                }
                if (!isset($meta['cards'][$i]) || !is_array($meta['cards'][$i])) {
                    $meta['cards'][$i] = [];
                }

                // merge incoming card fields on top of existing card entry
                $meta['cards'][$i] = array_merge($meta['cards'][$i], is_array($cardVals) ? $cardVals : []);
            }
            // If the request explicitly provided a cards array, trim any leftover entries
            // from existing meta so removals are persisted. We preserve merged data for
            // indexes provided, but delete any entries beyond the new length.
            if ($cardsProvided) {
                // Ensure indexes are sequential and drop extras
                $meta['cards'] = array_values($meta['cards']);
                $meta['cards'] = array_slice($meta['cards'], 0, count($validatedCards));
                // If an explicit empty array was sent, make sure cards is empty
                if (count($validatedCards) === 0) {
                    $meta['cards'] = [];
                }
            }
        }

        // simple file storage helper (public disk)
        $storeFile = function ($file, $path) {
            try {
                return Storage::disk('s3')->putFile($path, $file);
            } catch (\Exception $e) {
                return null;
            }
        };
        // --- Common web uploads (centralized) ---
        // Handle generic image/video/media uploads for any section
        if ($request->hasFile('image')) {
            $p = $storeFile($request->file('image'), 'sections');
            if ($p) {
                // delete previous image when replacing
                try {
                    if (!empty($section->background_image) && Storage::disk('s3')->exists($section->background_image)) {
                        Storage::disk('s3')->delete($section->background_image);
                    }
                } catch (\Exception $e) { /* ignore delete errors */ }
                $section->background_image = $p;
            }
        }
        if ($request->hasFile('video')) {
            $p = $storeFile($request->file('video'), 'sections/videos');
            if ($p) {
                // delete previous video when replacing
                try {
                    if (!empty($section->background_video) && Storage::disk('s3')->exists($section->background_video)) {
                        Storage::disk('s3')->delete($section->background_video);
                    }
                } catch (\Exception $e) { /* ignore delete errors */ }
                $section->background_video = $p;
                $meta['video_url'] = $p;
            }
        }
        if ($request->hasFile('media')) {
            $file = $request->file('media');
            $isVideo = str_starts_with((string) $file->getMimeType(), 'video/');
            if ($isVideo) {
                $p = $storeFile($file, 'sections/videos');
                if ($p && empty($section->background_video)) { $section->background_video = $p; $section->background_image = null; $meta['video_url'] = $p; }
            } else {
                $p = $storeFile($file, 'sections');
                if ($p && empty($section->background_image)) { $section->background_image = $p; $section->background_video = null; }
            }
        }

        // --- Mobile-specific uploads (separate from main section media handling) ---
        // Accepts: media_mobile (image|video), background_image_mobile, background_video_mobile
        // Only set keys if not already set by section-specific handlers to avoid overwriting.
            if ($request->hasFile('background_video_mobile')) {
            $p = $storeFile($request->file('background_video_mobile'), 'sections/videos');
            if ($p) {
                try {
                    if (!empty($meta['background_video_mobile']) && Storage::disk('s3')->exists($meta['background_video_mobile'])) {
                        Storage::disk('s3')->delete($meta['background_video_mobile']);
                    }
                } catch (\Exception $e) { /* ignore delete errors */ }
                $meta['background_video_mobile'] = $p;
            }
        }
        if ($request->hasFile('background_image_mobile')) {
            $p = $storeFile($request->file('background_image_mobile'), 'sections');
            if ($p) {
                try {
                    if (!empty($meta['background_image_mobile']) && Storage::disk('s3')->exists($meta['background_image_mobile'])) {
                        Storage::disk('s3')->delete($meta['background_image_mobile']);
                    }
                } catch (\Exception $e) { /* ignore delete errors */ }
                $meta['background_image_mobile'] = $p;
            }
        }
        if ($request->hasFile('media_mobile')) {
            $file = $request->file('media_mobile');
            $isVideo = str_starts_with((string) $file->getMimeType(), 'video/');
            if ($isVideo) {
                $p = $storeFile($file, 'sections/videos');
                if ($p) {
                    try {
                        if (!empty($meta['background_video_mobile']) && Storage::disk('s3')->exists($meta['background_video_mobile'])) {
                            Storage::disk('s3')->delete($meta['background_video_mobile']);
                        }
                    } catch (\Exception $e) { /* ignore delete errors */ }
                    $meta['background_video_mobile'] = $p;
                    $meta['background_image_mobile'] = null;
                }
            } else {
                $p = $storeFile($file, 'sections');
                if ($p) {
                    try {
                        if (!empty($meta['background_image_mobile']) && Storage::disk('s3')->exists($meta['background_image_mobile'])) {
                            Storage::disk('s3')->delete($meta['background_image_mobile']);
                        }
                    } catch (\Exception $e) { /* ignore delete errors */ }
                    $meta['background_image_mobile'] = $p;
                    $meta['background_video_mobile'] = null;
                }
            }
        }


        // ---------- Section-specific handling (simple if / elseif ladder) ----------
        // Sections sequence (for readability): Landing, Partnership, About, Insights, Interviews, Resources, Playbook-main, Interview-main

        // LANDING: main landing section (same role as previous 'hero') - generic media handling
        if ($name === 'landing') {
            if ($request->hasFile('end_image')) { $p = $storeFile($request->file('end_image'), 'sections'); if ($p) $meta['end_image'] = $p; }

        // PARTNERSHIP: image, video and end_image specific uploads
        } elseif ($name === 'partnership') {
            if ($request->hasFile('end_image')) { $p = $storeFile($request->file('end_image'), 'sections'); if ($p) $meta['end_image'] = $p; }

        // ABOUT: small page with an optional background image
        } elseif ($name === 'about') {
            //Image handled by common code

        // INSIGHTS: allow optional page background video upload stored to meta.video_url
        } elseif ($name === 'insights') {
            //video handled by common  code
        // INTERVIEWS: normalize featured_interviews array and cap to default 7
        } elseif ($name === 'interviews') {
            //Image handled by common code
            if (isset($meta['featured_interviews']) && is_array($meta['featured_interviews'])) {
                $ids = array_values(array_filter(array_map('intval', $meta['featured_interviews'])));
                $max = isset($meta['max_featured_interviews']) ? intval($meta['max_featured_interviews']) : 7;
                $max = $max > 0 ? $max : 7;
                $meta['featured_interviews'] = array_slice($ids, 0, $max);
            }

        // RESOURCES: per-card background uploads (meta.cards[*][background_file])
        } elseif ($name === 'resources') {
            //Image & video handled by common code
            $metaFiles = $request->file('meta') ?? null;
            if (is_array($metaFiles) && !empty($metaFiles['cards']) && is_array($metaFiles['cards'])) {
                foreach ($metaFiles['cards'] as $index => $cardFiles) {
                    if (is_array($cardFiles) && !empty($cardFiles['background_file'])) {
                        $file = $cardFiles['background_file'];
                        $p = $storeFile($file, 'sections/resources');
                        if (!$p) continue;
                        if (!isset($meta['cards']) || !is_array($meta['cards'])) $meta['cards'] = [];
                        if (!isset($meta['cards'][$index]) || !is_array($meta['cards'][$index])) $meta['cards'][$index] = [];
                        $meta['cards'][$index]['background'] = $p;
                    }
                }
            }
            // ABOUT: small page with an optional background image
        } elseif ($name === 'playbook-main') {
            //Image & video handled by common code
            if ($request->hasFile('playbook_video')) {
                $p = $storeFile($request->file('playbook_video'), 'sections/videos');
                if ($p) {
                    try {
                        if (!empty($meta['playbook_video']) && Storage::disk('s3')->exists($meta['playbook_video'])) {
                            Storage::disk('s3')->delete($meta['playbook_video']);
                        }
                    } catch (\Exception $e) { /* ignore delete errors */ }
                    $meta['playbook_video'] = $p;
                }
            }
        } elseif ($name === 'interview-main') {
            //Image & videos handled by common code
        }

        // ensure max_featured_interviews is an integer when provided
        if (isset($meta['max_featured_interviews'])) {
            $meta['max_featured_interviews'] = intval($meta['max_featured_interviews']);
        }
        $section->meta = empty($meta) ? null : $meta;
        $section->save();

        // Invalidate homepage & policies cache so API returns fresh content
        try { Cache::forget('homepage:v1'); Cache::forget("policies:{$name}"); } catch (\Exception $e) { /* ignore cache errors */ }

        return back()->with('success', ucfirst($name) . ' section updated successfully.');
    }

    private function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:255'],
            'content' => ['nullable', 'string'],
            'meta' => ['nullable', 'array'],
            'meta.*' => ['nullable'],
            'meta.cards' => ['nullable', 'array'],
            'meta.cards.*.title' => ['nullable', 'string', 'max:255'],
            'meta.cards.*.value' => ['nullable', 'string'],
            'meta.cards.*.text' => ['nullable', 'string'],
            'meta.cards.*.description' => ['nullable', 'string'],
            'meta.cards.*.background' => ['nullable', 'string'],
            'meta.cards.*.url' => ['nullable', 'url', 'max:2048'],
            'meta.cards.*.background_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:10240'],
            'meta.featured_interviews' => ['nullable', 'array'],
            'meta.featured_interviews.*' => ['integer'],
            'meta.max_featured_interviews' => ['nullable', 'integer'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:10240'],
            'video' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm,video/ogg,video/x-matroska', 'max:51200'],
            'background_video_mobile' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm,video/ogg,video/x-matroska', 'max:51200'],
            'background_image_mobile' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:10240'],
            'end_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:10240'],
            'media' => ['nullable', 'file', 'max:51200', 'mimetypes:image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,video/ogg,video/x-matroska'],
            'media_mobile' => ['nullable', 'file', 'max:51200', 'mimetypes:image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,video/ogg,video/x-matroska'],
            'media_kind' => ['nullable', 'in:image,video'],
            'media_kind_mobile' => ['nullable', 'in:image,video'],
            'playbook_video' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm,video/ogg,video/x-matroska', 'max:51200'],
        ];
    }
}
