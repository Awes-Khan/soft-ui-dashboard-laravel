<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Interview;
use App\Models\Section;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class InterviewController extends Controller
{
    /**
     * Maximum number of interviews that may be featured on home.
     * Can be overridden via config('settings.max_featured_interviews') or env('MAX_FEATURED_INTERVIEWS').
     */
    protected $maxFeatured = 7;

    /**
     * Constructor — allow configuring maximum featured interviews.
     */
    public function __construct()
    {
        // prefer section-specific meta (interviews.max_featured_interviews), otherwise default to 7
        $this->maxFeatured = 7;
        try {
            $sec = Section::where('name', 'interviews')->first();
            if ($sec && is_array($sec->meta) && isset($sec->meta['max_featured_interviews'])) {
                $val = intval($sec->meta['max_featured_interviews']);
                if ($val > 0) $this->maxFeatured = $val;
            }
        } catch (\Exception $e) {
            $this->maxFeatured = 7;
        }
    }

    /**
     * Show interviews management page.
     */
    public function index(Request $request)
    {
        $q = $request->query('q');
        $filter = $request->query('filter'); // 'active' | 'featured' | null

        // Build a database query so we can paginate results instead of loading all into memory.
        $query = Interview::query();

        // Basic text search on title, name, designation (DB-level)
        if (!empty($q)) {
            $like = '%' . $q . '%';
            $query->where(function ($sub) use ($like) {
                $sub->where('title', 'like', $like)
                    ->orWhere('name', 'like', $like)
                    ->orWhere('designation', 'like', $like);
            });
        }

        // Filter by active or featured if requested
        if ($filter === 'active') {
            $query->where('is_active', true);
        } elseif ($filter === 'featured') {
            // Eloquent supports JSON arrow operator for -> access
            $query->where('meta->featured_home', true);
        }

        // Default ordering: newest first. You can adjust to include JSON meta ordering if desired.
        $query->orderByDesc('created_at');

        // Paginate — 10 per page (adjustable)
        $perPage = 10;
        $interviews = $query->paginate($perPage)->withQueryString();

        // Count featured items for UI badge (global count)
        $featuredCount = Interview::where('meta->featured_home', true)->count();

        return view('admin.interviews.index', [
            'interviews' => $interviews,
            'q' => $q,
            'filter' => $filter,
            'featuredCount' => $featuredCount,
        ]);
    }

    /**
     * Show create form.
     *
     * NOTE: For now we keep this simple and redirect back to index with a message.
     * You can replace this with a proper create view later.
     */
    public function create()
    {
        // compute next defaults from DB so form can prefill values
        $maxOrder = Interview::all()->map(fn($it) => isset($it->meta['featured_order']) ? intval($it->meta['featured_order']) : 0)->max();
        $nextFeaturedOrder = $maxOrder ? $maxOrder + 1 : 1;
        $maxSort = Interview::all()->map(fn($it) => isset($it->meta['sort_order']) ? intval($it->meta['sort_order']) : 0)->max();
        $nextSortOrder = $maxSort ? $maxSort + 1 : 1;

        $featuredCount = Interview::where('meta->featured_home', true)->count();
        return view('admin.interviews.create', compact('nextFeaturedOrder', 'nextSortOrder', 'featuredCount'));
    }

    /**
     * Handle store request.
     *
     * Kept minimal: redirects back to index. Implement full create logic when ready.
     */
    public function store(Request $request)
    {
        // validate input
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
            'designation' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'video_url' => 'nullable|url|max:2048',
            'thumbnail' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:10240',
            'vertical_thumbnail' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:10240',
            'is_active' => 'nullable',
            'meta.featured_home' => 'nullable',
            'meta.featured_order' => 'nullable|integer',
            'meta.sort_order' => 'nullable|integer',
            'meta.duration' => 'nullable|string',
        ]);
        // handle thumbnail upload
        if ($request->hasFile('thumbnail')) {
            $path = Storage::disk('s3')->putFile('interviews', $request->file('thumbnail'));
            $data['thumbnail'] = $path;
        }

        // handle video url (store in video_url)
        if ($request->filled('video_url')) {
            $data['video_url'] = $request->input('video_url');
        }

        // handle vertical thumbnail upload (stored inside meta)
        $meta = $data['meta'] ?? [];
        if ($request->hasFile('vertical_thumbnail')) {
            $vpath = Storage::disk('s3')->putFile('interviews', $request->file('vertical_thumbnail'));
            $meta['vertical_thumbnail'] = $vpath;
        }
        $data['meta'] = $meta;

        // build slug
        $slug = $data['slug'] ?? null;
        if (empty($slug)) {
            $slug = Str::slug($data['title'] ?? 'interview');
            if (empty($slug)) $slug = 'interview-' . time();
        }
        // ensure unique
        $base = $slug; $i = 1;
        while (Interview::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }
        $data['slug'] = $slug;

        // normalize is_active
        $data['is_active'] = $request->has('is_active') ? true : false;

        // If incoming request wants this interview to be featured, only allow when active and under limit
        if (!empty($data['meta']['featured_home'])) {
            if (empty($data['is_active'])) {
                return redirect()->back()->withInput()->with('error', 'Interview must be active to be featured');
            }
            $currentFeatured = Interview::all()->filter(fn($it) => isset($it->meta['featured_home']) && $it->meta['featured_home'])->count();
            if ($currentFeatured === 0) {
                $this->clearAllFeaturedOrderIfNoneFeatured();
            }
            if ($currentFeatured >= $this->maxFeatured) {
                return redirect()->back()->withInput()->with('error', 'Maximum of ' . $this->maxFeatured . ' featured interviews allowed');
            }
        }

        // If featured_home was requested but no featured_order provided, assign next available order
        if (!empty($data['meta']['featured_home']) && empty($data['meta']['featured_order'])) {
            $countFeatured = Interview::all()->filter(fn($it) => isset($it->meta['featured_home']) && $it->meta['featured_home'])->count();
            $data['meta']['featured_order'] = $countFeatured + 1;
        }

        // If no sort_order provided, default to next highest sort_order so new items appear last
        if (empty($data['meta']['sort_order'])) {
            $maxSort = Interview::all()->map(fn($it) => isset($it->meta['sort_order']) ? intval($it->meta['sort_order']) : 0)->max();
            $data['meta']['sort_order'] = $maxSort ? $maxSort + 1 : 1;
        }

        // create interview
        $interview = Interview::create($data);

        // resequence and update section meta
        $this->resequenceFeatured();

        return redirect('admins/interviews')->with('success', 'Interview created successfully.');
    }

    /**
     * Show edit form for an interview.
     *
     * Currently redirecting back to index; implement edit view later.
     */
    public function edit($id)
    {
        $interview = Interview::findOrFail($id);
        // compute next defaults for inputs if missing
        $maxOrder = Interview::all()->map(fn($it) => isset($it->meta['featured_order']) ? intval($it->meta['featured_order']) : 0)->max();
        $nextFeaturedOrder = $maxOrder ? $maxOrder + 1 : 1;
        $maxSort = Interview::all()->map(fn($it) => isset($it->meta['sort_order']) ? intval($it->meta['sort_order']) : 0)->max();
        $nextSortOrder = $maxSort ? $maxSort + 1 : 1;

        $featuredCount = Interview::where('meta->featured_home', true)->count();
        return view('admin.interviews.edit', compact('interview', 'nextFeaturedOrder', 'nextSortOrder', 'featuredCount'));
    }

    /**
     * Handle update request.
     *
     * Kept minimal for now.
     */
    public function update(Request $request, $id)
    {
        $interview = Interview::findOrFail($id);

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
            'designation' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'video_url' => 'nullable|url|max:2048',
            'thumbnail' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:10240',
            'vertical_thumbnail' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:10240',
            'is_active' => 'nullable',
            'meta.featured_home' => 'nullable',
            'meta.featured_order' => 'nullable|integer',
            'meta.sort_order' => 'nullable|integer',
            'meta.duration' => 'nullable|string',
        ]);

        // handle thumbnail upload (replace existing)
        if ($request->hasFile('thumbnail')) {
            // delete old if present
            if (!empty($interview->thumbnail) && Storage::disk('s3')->exists($interview->thumbnail)) {
                Storage::disk('s3')->delete($interview->thumbnail);
            }
            $path = Storage::disk('s3')->putFile('interviews', $request->file('thumbnail'));
            $data['thumbnail'] = $path;
        }

        // handle video url (replace existing)
        if ($request->filled('video_url')) {
            $data['video_url'] = $request->input('video_url');
        }

        // handle vertical thumbnail upload (store inside meta); delete old if replaced
        $meta = is_array($interview->meta) ? $interview->meta : [];
        if ($request->hasFile('vertical_thumbnail')) {
            if (!empty($meta['vertical_thumbnail']) && Storage::disk('s3')->exists($meta['vertical_thumbnail'])) {
                Storage::disk('s3')->delete($meta['vertical_thumbnail']);
            }
            $vpath = Storage::disk('s3')->putFile('interviews', $request->file('vertical_thumbnail'));
            $meta['vertical_thumbnail'] = $vpath;
        }
        $incomingMeta = $data['meta'] ?? [];

        // slug handling: if empty, regenerate; ensure unique(not counting current)
        $slug = $data['slug'] ?? null;
        if (empty($slug)) {
            $slug = Str::slug($data['title'] ?? $interview->title);
            if (empty($slug)) $slug = 'interview-' . time();
        }
        $base = $slug; $i = 1;
        while (Interview::where('slug', $slug)->where('id', '!=', $interview->id)->exists()) {
            $slug = $base . '-' . $i++;
        }
        $data['slug'] = $slug;

        $data['is_active'] = $request->has('is_active') ? true : false;

        // merge meta arrays carefully
        $existingMeta = is_array($interview->meta) ? $interview->meta : [];
        $incomingMeta = $data['meta'] ?? [];
        $finalMeta = array_merge($existingMeta, is_array($incomingMeta) ? $incomingMeta : []);
        // interpret featured checkbox: present -> true, absent -> false
        if ($request->has('meta.featured_home')) {
            $finalMeta['featured_home'] = true;
        } else {
            $finalMeta['featured_home'] = false;
            if (isset($finalMeta['featured_order'])) unset($finalMeta['featured_order']);
        }
        $data['meta'] = $finalMeta;

        // If featured is newly enabled here and no featured_order given, assign next available
        $wasFeatured = isset($interview->meta['featured_home']) && $interview->meta['featured_home'];
        $willBeFeatured = isset($data['meta']['featured_home']) && $data['meta']['featured_home'];

        // If we're turning featured on for this interview (was not featured before), enforce active state and limit
        if ($willBeFeatured && !$wasFeatured) {
            if (empty($data['is_active'])) {
                return redirect()->back()->withInput()->with('error', 'Interview must be active to be featured');
            }
            $currentFeatured = Interview::all()->filter(fn($it) => isset($it->meta['featured_home']) && $it->meta['featured_home'])->count();
            if ($currentFeatured === 0) {
                $this->clearAllFeaturedOrderIfNoneFeatured();
            }
            if ($currentFeatured >= $this->maxFeatured) {
                return redirect()->back()->withInput()->with('error', 'Maximum of ' . $this->maxFeatured . ' featured interviews allowed');
            }
            if (empty($data['meta']['featured_order'])) {
                $data['meta']['featured_order'] = $currentFeatured + 1;
            }
        }

        // If featured was removed, call toggleFeature to properly unfeature and resequence immediately
        $shouldResequenceAfter = false;
        if (!$willBeFeatured && $wasFeatured) {
            if (isset($data['meta']['featured_order'])) unset($data['meta']['featured_order']);
            // call toggleFeature to unset featured flag and resequence
            try { $this->toggleFeature($request, $interview->id); } catch (\Exception $e) { /* ignore, will resequence below */ }
            $shouldResequenceAfter = false;
        }

        // If no sort_order provided, default to next highest sort_order
        if (empty($data['meta']['sort_order'])) {
            $maxSort = Interview::all()->map(fn($it) => isset($it->meta['sort_order']) ? intval($it->meta['sort_order']) : 0)->max();
            $data['meta']['sort_order'] = $maxSort ? $maxSort + 1 : 1;
        }

        $interview->update($data);

        if ($shouldResequenceAfter) {
            $this->resequenceFeatured();
        }

        // resequence and update section meta
        $this->resequenceFeatured();

        return redirect('admins/interviews')->with('success', 'Interview updated successfully.');
    }

    /**
     * Toggle active state for an interview.
     */
    public function toggleActive($id)
    {
        $interview = Interview::findOrFail($id);
        $interview->is_active = ! (bool) $interview->is_active;

        // If we're deactivating, also remove featured flag and resequence featured items
        $wasFeatured = isset($interview->meta['featured_home']) && $interview->meta['featured_home'];
        if (! $interview->is_active && $wasFeatured) {
            $meta = is_array($interview->meta) ? $interview->meta : [];
            $meta['featured_home'] = false;
            unset($meta['featured_order']);
            $interview->meta = $meta;
        }

        $interview->save();

        if (! $interview->is_active && $wasFeatured) {
            // resequence remaining featured items
            $this->resequenceFeatured();
        }

        return response()->json(['ok' => true, 'is_active' => $interview->is_active, 'featured_removed' => ($wasFeatured && ! $interview->is_active)]);
    }

    /**
     * Toggle featured flag for home:
     *  - disable: remove flag and featured_order, then resequence others
     *  - enable: ensure max 7 featured, append to end with featured_order
     */
    public function toggleFeature(Request $request, $id)
    {
        $interview = Interview::findOrFail($id);
        $meta = is_array($interview->meta) ? $interview->meta : [];

        $isFeatured = isset($meta['featured_home']) && $meta['featured_home'];

        if ($isFeatured) {
            // Turn off featured
            $meta['featured_home'] = false;
            unset($meta['featured_order']);
            $interview->meta = $meta;
            $interview->save();

            // Resequence remaining featured items, so their orders are contiguous
            $this->resequenceFeatured();
            // Invalidate homepage cache so API returns fresh content
            try { Cache::forget('homepage:v1'); } catch (\Exception $e) { /* ignore cache errors */ }

            return response()->json(['ok' => true, 'featured' => false]);
        }

        // Enabling: check current count to enforce max 7
        // Only allow enabling featured when the interview is active

        if (empty($interview->is_active)) {
            return response()->json(['ok' => false, 'message' => 'Interview must be active to be featured'], 422);
        }

        // Enforce max featured limit
        $currentFeatured = Interview::all()->filter(fn($it) => isset($it->meta['featured_home']) && $it->meta['featured_home'])->count();
        // If currently there are no featured items, clear any stale featured_order values so ordering starts fresh
        if ($currentFeatured === 0) {
            $this->clearAllFeaturedOrderIfNoneFeatured();
        }
        if ($currentFeatured >= $this->maxFeatured) {
            return response()->json(['ok' => false, 'message' => 'Maximum of ' . $this->maxFeatured . ' featured interviews allowed'], 422);
        }

        // Enable featured and set its featured_order to the next number (based on current featured count)
        $meta['featured_home'] = true;
        $currentFeatured = Interview::all()->filter(fn($it) => isset($it->meta['featured_home']) && $it->meta['featured_home'])->count();
        $meta['featured_order'] = $currentFeatured + 1;
        $interview->meta = $meta;
        $interview->save();
//<<<<<<< Updated upstream
        // resequence and update section meta
        $this->resequenceFeatured();
        // Invalidate homepage cache so API returns fresh content
        try { Cache::forget('homepage:v1'); } catch (\Exception $e) { /* ignore cache errors */ }
        return response()->json(['ok' => true, 'featured' => true, 'order' => $meta['featured_order']]);
//=======
//
//        // Ensure contiguous ordering
//        $this->resequenceFeatured();
//
//        $interview->refresh();
//        return response()->json(['ok' => true, 'featured' => true, 'order' => $interview->featuredOrder()]);
//>>>>>>> Stashed changes
    }

    /**
     * Delete an interview and resequence featured items.
     */
    public function destroy($id)
    {
        $interview = Interview::findOrFail($id);
        $interview->delete();
        $this->resequenceFeatured();
        return response()->json(['ok' => true]);
    }

    /**
     * Ensure featured_order for featured interviews are contiguous starting at 1.
     */
    protected function resequenceFeatured()
    {
        // Collect currently flagged featured items and sort by existing order (or created_at fallback)
        $featured = Interview::all()
            ->filter(fn($it) => isset($it->meta['featured_home']) && $it->meta['featured_home'])
            ->sortBy(function($it){
                $meta = is_array($it->meta) ? $it->meta : [];
                if (isset($meta['featured_order'])) return intval($meta['featured_order']);
                return strtotime($it->created_at);
            })
            ->values();

        // Reassign contiguous orders for all featured items
        foreach ($featured as $index => $item) {
            $meta = is_array($item->meta) ? $item->meta : [];
            $meta['featured_home'] = true;
            $meta['featured_order'] = $index + 1;
            $item->meta = $meta;
            $item->save();
        }
        // update section meta list
        $section = Section::firstOrCreate(['name' => 'interviews']);
        $smeta = is_array($section->meta) ? $section->meta : [];
        $smeta['featured_interviews'] = array_map(fn($it) => $it->id, $featured->all());
        $section->meta = $smeta;
        $section->save();
    }

    /**
     * If there are no featured items, remove any stale 'featured_order' values
     * across all interviews so the next assigned order starts from 1.
     */
    protected function clearAllFeaturedOrderIfNoneFeatured()
    {
        $currentFeatured = Interview::all()->filter(fn($it) => isset($it->meta['featured_home']) && $it->meta['featured_home'])->count();
        if ($currentFeatured > 0) return;

        $all = Interview::all();
        foreach ($all as $it) {
            $m = is_array($it->meta) ? $it->meta : [];
            if (isset($m['featured_order'])) {
                unset($m['featured_order']);
                $it->meta = $m;
                $it->save();
            }
        }
    }
    /**
     * Try to get video duration in seconds using ffprobe. Returns float seconds or null.
     */
    protected function getVideoDurationSeconds(string $filePath): ?float
    {
        if (!file_exists($filePath)) return null;
        // check ffprobe availability
        $which = null;
        if (function_exists('shell_exec')) {
            $which = trim(shell_exec('command -v ffprobe 2>/dev/null')) ?: null;
        }
        if (empty($which)) return null;

        // run ffprobe
        $cmd = escapeshellcmd($which) . " -v error -show_entries format=duration -of default=noprint_wrappers=1:nokey=1 " . escapeshellarg($filePath);
        $out = null;
        if (function_exists('shell_exec')) {
            $out = trim(shell_exec($cmd));
        }
        if ($out === null || $out === '') return null;
        $seconds = floatval($out);
        return $seconds > 0 ? $seconds : null;
    }

    /**
     * Format seconds into H:MM:SS or MM:SS
     */
    protected function formatDuration(float $seconds): string
    {
        $seconds = intval(round($seconds));
        $h = intdiv($seconds, 3600);
        $m = intdiv($seconds % 3600, 60);
        $s = $seconds % 60;
        if ($h > 0) return sprintf('%d:%02d:%02d', $h, $m, $s);
        return sprintf('%02d:%02d', $m, $s);
    }
}

