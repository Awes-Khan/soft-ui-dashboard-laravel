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
        // prefer admin.interviews.*, then admin.playbooks.*, then admin.sections.*, then fallback
        if (View::exists("admin.playbooks.$name")) {
            $view = "admin.playbooks.$name";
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

        // ---------- Section-specific handling (simple if / elseif ladder) ----------
        // Sections sequence (for readability): Landing, Partnership, About, Insights, Interviews, Resources

        // LANDING: main landing section (same role as previous 'hero') - generic media handling
        if ($name === 'landing') {
            if ($request->hasFile('image')) { $p = $storeFile($request->file('image'), 'sections'); if ($p) $section->background_image = $p; }
            if ($request->hasFile('video')) { $p = $storeFile($request->file('video'), 'sections/videos'); if ($p) { $section->background_video = $p; $meta['video_url'] = $p; } }
            // mobile media picker (image or video) stored in meta
            if ($request->hasFile('media_mobile')) {
                $file = $request->file('media_mobile');
                $isVideo = str_starts_with((string) $file->getMimeType(), 'video/');
                if ($isVideo) { $p = $storeFile($file, 'sections/videos'); if ($p) { $meta['background_video_mobile'] = $p; $meta['background_image_mobile'] = null; } }
                else { $p = $storeFile($file, 'sections'); if ($p) { $meta['background_image_mobile'] = $p; $meta['background_video_mobile'] = null; } }
            }
            if ($request->hasFile('background_video_mobile')) { $p = $storeFile($request->file('background_video_mobile'), 'sections/videos'); if ($p) { $section->background_video = $p; $meta['background_video_mobile_url'] = $p; } }
            if ($request->hasFile('end_image')) { $p = $storeFile($request->file('end_image'), 'sections'); if ($p) $meta['end_image'] = $p; }
            // legacy media picker support background_video_mobile
            if ($request->hasFile('media')) {
                $file = $request->file('media');
                $isVideo = str_starts_with((string) $file->getMimeType(), 'video/');
                if ($isVideo) { $p = $storeFile($file, 'sections/videos'); if ($p) { $section->background_video = $p; $section->background_image = null; } }
                if ($isVideo) { $meta['video_url'] = $p ?? ($meta['video_url'] ?? null); }
                else { $p = $storeFile($file, 'sections'); if ($p) { $section->background_image = $p; $section->background_video = null; } }
            }

        // PARTNERSHIP: image, video and end_image specific uploads
        } elseif ($name === 'partnership') {
            if ($request->hasFile('image')) { $p = $storeFile($request->file('image'), 'sections'); if ($p) $section->background_image = $p; }
            if ($request->hasFile('video')) { $p = $storeFile($request->file('video'), 'sections/videos'); if ($p) { $section->background_video = $p; $meta['video_url'] = $p; } }
            if ($request->hasFile('end_image')) { $p = $storeFile($request->file('end_image'), 'sections'); if ($p) $meta['end_image'] = $p; }
            // mobile media picker (image or video) stored in meta for partnership
            if ($request->hasFile('media_mobile')) {
                $file = $request->file('media_mobile');
                $isVideo = str_starts_with((string) $file->getMimeType(), 'video/');
                if ($isVideo) { $p = $storeFile($file, 'sections/videos'); if ($p) { $meta['background_video_mobile'] = $p; $meta['background_image_mobile'] = null; } }
                else { $p = $storeFile($file, 'sections'); if ($p) { $meta['background_image_mobile'] = $p; $meta['background_video_mobile'] = null; } }
            }
            if ($request->hasFile('background_video_mobile')) { $p = $storeFile($request->file('background_video_mobile'), 'sections/videos'); if ($p) { $meta['background_video_mobile'] = $p; } }
            if ($request->hasFile('background_image_mobile')) { $p = $storeFile($request->file('background_image_mobile'), 'sections'); if ($p) { $meta['background_image_mobile'] = $p; } }

        // ABOUT: small page with an optional background image
        } elseif ($name === 'about') {
            if ($request->hasFile('image')) { $p = $storeFile($request->file('image'), 'sections'); if ($p) $section->background_image = $p; }

        // INSIGHTS: allow optional page background video upload stored to meta.video_url
        } elseif ($name === 'insights') {
            // store insights page background video as section background_video
            if ($request->hasFile('video')) { $p = $storeFile($request->file('video'), 'sections/videos'); if ($p) $section->background_video = $p; }
            // mobile background video for insights stored in meta
            if ($request->hasFile('background_video_mobile')) { $p = $storeFile($request->file('background_video_mobile'), 'sections/videos'); if ($p) { $meta['background_video_mobile'] = $p; } }

        // INTERVIEWS: normalize featured_interviews array and cap to 6
        } elseif ($name === 'interviews') {
            // store main background image for interviews section if provided
            if ($request->hasFile('image')) { $p = $storeFile($request->file('image'), 'sections'); if ($p) $section->background_image = $p; }
            // store mobile-specific background image into meta
            if ($request->hasFile('background_image_mobile')) { $p = $storeFile($request->file('background_image_mobile'), 'sections'); if ($p) { $meta['background_image_mobile'] = $p; } }

            if (isset($meta['featured_interviews']) && is_array($meta['featured_interviews'])) {
                $ids = array_values(array_filter(array_map('intval', $meta['featured_interviews'])));
                $meta['featured_interviews'] = array_slice($ids, 0, 6);
            }

        // RESOURCES: per-card background uploads (meta.cards[*][background_file])
        } elseif ($name === 'resources') {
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
            // also allow a main image for resources
            if ($request->hasFile('image')) { $p = $storeFile($request->file('image'), 'sections'); if ($p) $section->background_image = $p; }
            // allow resources section background video
            if ($request->hasFile('video')) { $p = $storeFile($request->file('video'), 'sections/videos'); if ($p) $section->background_video = $p; }
            // mobile-specific background video for resources stored in meta
            if ($request->hasFile('background_video_mobile')) { $p = $storeFile($request->file('background_video_mobile'), 'sections/videos'); if ($p) { $meta['background_video_mobile'] = $p; } }
            // ABOUT: small page with an optional background image
        } elseif ($name === 'playbook-main') {
            if ($request->hasFile('image')) { $p = $storeFile($request->file('image'), 'sections'); if ($p) $section->background_image = $p; }
            if ($request->hasFile('video')) { $p = $storeFile($request->file('video'), 'sections/videos'); if ($p) $section->background_video = $p; }
            // legacy media picker support
            if ($request->hasFile('media')) {
                $file = $request->file('media');
                $isVideo = str_starts_with((string) $file->getMimeType(), 'video/');
                if ($isVideo) { $p = $storeFile($file, 'sections/videos'); if ($p) { $section->background_video = $p; $section->background_image = null; } }
                else { $p = $storeFile($file, 'sections'); if ($p) { $section->background_image = $p; $section->background_video = null; } }
            }
        } elseif ($name === 'interview-main') {
            // main hero for Interviews page: allow image/video or legacy media picker
            if ($request->hasFile('image')) { $p = $storeFile($request->file('image'), 'sections'); if ($p) $section->background_image = $p; }
            if ($request->hasFile('video')) { $p = $storeFile($request->file('video'), 'sections/videos'); if ($p) { $section->background_video = $p; $meta['video_url'] = $p; } }
            if ($request->hasFile('media')) {
                $file = $request->file('media');
                $isVideo = str_starts_with((string) $file->getMimeType(), 'video/');
                if ($isVideo) { $p = $storeFile($file, 'sections/videos'); if ($p) { $section->background_video = $p; $section->background_image = null; } }
                else { $p = $storeFile($file, 'sections'); if ($p) { $section->background_image = $p; $section->background_video = null; } }
            }
        }

        // --- Mobile-specific uploads (separate from main section media handling) ---
        // Accepts: media_mobile (image|video), background_image_mobile, background_video_mobile
        // Only set keys if not already set by section-specific handlers to avoid overwriting.
        if ($request->hasFile('media_mobile')) {
            $file = $request->file('media_mobile');
            $isVideo = str_starts_with((string) $file->getMimeType(), 'video/');
            if ($isVideo) {
                $p = $storeFile($file, 'sections/videos');
                if ($p && empty($meta['background_video_mobile'])) { $meta['background_video_mobile'] = $p; $meta['background_image_mobile'] = null; }
            } else {
                $p = $storeFile($file, 'sections');
                if ($p && empty($meta['background_image_mobile'])) { $meta['background_image_mobile'] = $p; $meta['background_video_mobile'] = null; }
            }
        }
        if ($request->hasFile('background_video_mobile')) {
            $p = $storeFile($request->file('background_video_mobile'), 'sections/videos');
            if ($p && empty($meta['background_video_mobile'])) { $meta['background_video_mobile'] = $p; }
        }
        if ($request->hasFile('background_image_mobile')) {
            $p = $storeFile($request->file('background_image_mobile'), 'sections');
            if ($p && empty($meta['background_image_mobile'])) { $meta['background_image_mobile'] = $p; }
        }

        // write meta and save the section
        $section->meta = empty($meta) ? null : $meta;
        $section->save();

        // Invalidate homepage cache so API returns fresh content
        try { Cache::forget('homepage:v1'); } catch (\Exception $e) { /* ignore cache errors */ }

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
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:10240'],
            'video' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm,video/ogg,video/x-matroska', 'max:51200'],
            'background_video_mobile' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm,video/ogg,video/x-matroska', 'max:51200'],
            'background_image_mobile' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:10240'],
            'end_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:10240'],
            'media' => ['nullable', 'file', 'max:51200', 'mimetypes:image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,video/ogg,video/x-matroska'],
            'media_mobile' => ['nullable', 'file', 'max:51200', 'mimetypes:image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,video/ogg,video/x-matroska'],
            'media_kind' => ['nullable', 'in:image,video'],
            'media_kind_mobile' => ['nullable', 'in:image,video'],
        ];
    }
}
