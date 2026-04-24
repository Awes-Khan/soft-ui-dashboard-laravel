<?php

namespace App\Http\Controllers;

use App\Models\Section;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

class PageController extends Controller
{
    public function edit($name)
    {
        $section = Section::firstOrCreate(['name' => $name]);
        $view = View::exists("admin.sections.$name") ? "admin.sections.$name" : 'admin.sections.edit';

        return view($view, compact('section', 'name'));
    }

    public function update(Request $request, $name)
    {
        // validate incoming data first
        $validated = $request->validate($this->rules());

        // get or create the section row
        $section = Section::firstOrCreate(['name' => $name]);

        // simple, clear updates for title and content only when they are present in the request
        if ($request->exists('title')) {
            $section->title = $validated['title'] ?? null;
        }
        if ($request->exists('content')) {
            $section->content = $validated['content'] ?? null;
        }

        // merge incoming meta with existing meta so we dont accidentally wipe other keys
        $meta = array_merge(is_array($section->meta) ? $section->meta : [], $validated['meta'] ?? []);

        // small helper to store files and return path. keeps code DRY.
        $storeFile = function ($file, $path) {
            try {
                return $file->store($path, 'public');
            } catch (\Exception $e) {
                // if storing fails, just return null. caller can decide what to do
                return null;
            }
        };

        // handle main image upload (About / generic image)
        if ($request->hasFile('image')) {
            $p = $storeFile($request->file('image'), 'sections');
            if ($p) $section->background_image = $p;
        }

        // handle background video
        if ($request->hasFile('video')) {
            $p = $storeFile($request->file('video'), 'sections/videos');
            if ($p) {
                $section->background_video = $p;
                $meta['video_url'] = $p;
            }
        }

        // end image (saved inside meta)
        if ($request->hasFile('end_image')) {
            $p = $storeFile($request->file('end_image'), 'sections');
            if ($p) $meta['end_image'] = $p;
        }

        // Handle per-card uploaded files that come under meta[cards][i][background_file]
        // Request->file('meta') returns nested arrays for inputs named meta[...] with files
        $metaFiles = $request->file('meta') ?? null;
        if (is_array($metaFiles) && !empty($metaFiles['cards']) && is_array($metaFiles['cards'])) {
            foreach ($metaFiles['cards'] as $index => $cardFiles) {
                if (is_array($cardFiles) && !empty($cardFiles['background_file'])) {
                    $file = $cardFiles['background_file'];
                    $p = $storeFile($file, 'sections/resources');
                    if (!$p) continue; // skip if storing failed

                    // ensure meta.cards exists and is an array
                    if (!isset($meta['cards']) || !is_array($meta['cards'])) {
                        $meta['cards'] = [];
                    }
                    if (!isset($meta['cards'][$index]) || !is_array($meta['cards'][$index])) {
                        $meta['cards'][$index] = [];
                    }

                    // write stored path into card background key so blades can show it
                    $meta['cards'][$index]['background'] = $p;
                }
            }
        }

        // Backward-compatible handler for the existing hero media picker.
        if ($request->hasFile('media')) {
            $file = $request->file('media');
            $isVideo = str_starts_with((string) $file->getMimeType(), 'video/');

            if ($isVideo) {
                $p = $storeFile($file, 'sections/videos');
                if ($p) {
                    $section->background_video = $p;
                    $section->background_image = null;
                }
            } else {
                $p = $storeFile($file, 'sections');
                if ($p) {
                    $section->background_image = $p;
                    $section->background_video = null;
                }
            }
        }

        // commit meta and save
        $section->meta = empty($meta) ? null : $meta;
        $section->save();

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
            'meta.cards.*.description' => ['nullable', 'string'],
            'meta.cards.*.background' => ['nullable', 'string'],
            'meta.cards.*.background_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:10240'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:10240'],
            'video' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm,video/ogg', 'max:51200'],
            'end_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:10240'],
            'media' => ['nullable', 'file', 'max:51200', 'mimetypes:image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,video/ogg'],
            'media_kind' => ['nullable', 'in:image,video'],
        ];
    }
}
