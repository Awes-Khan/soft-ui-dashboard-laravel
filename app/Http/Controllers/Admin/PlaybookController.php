<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Playbook;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PlaybookController extends Controller
{
    public function edit()
    {


        $sections = Playbook::where('is_active', true)->orderBy('section_sort_order')->get();

        $response =  [
                'playbook' => (object)['meta' =>
                    ['sections' => $sections->map(function ($section) {
                        return [
                            'id' => $section->section_key,
                            'title' => $section->section_title,
                            'subTitle' => $section->section_subtitle,
                            'sort_order' => $section->section_sort_order,
                            'mainImage' => $section->mainImage,
                            'columns' => $section->columns,
                        ];
                        })->toArray()
                    ]
                ]
            ];
        return view('admin.playbooks.playbook', $response);
    }

    public function update(Request $request)
    {
        $validated = $request->validate($this->rules());
        $sections = $validated['meta']['sections'] ?? [];
        $existing = Playbook::get()->keyBy('section_key');
        $submittedKeys = [];
        foreach ($sections as $idx => $s) {
            $key = $s['id'] ?? null; $submittedKeys[] = $key;
            $columns = $s['columns'] ?? null;
            $mainImage = $s['mainImage'] ?? ($existing->has($key) ? $existing->get($key)->mainImage : null);
            if ($request->hasFile("meta.sections.$idx.main_image_file")) {
                // delete previous main image from S3 if present
                try {
                    $old = ($existing->has($key) ? $existing->get($key)->mainImage : null);
                    if (!empty($old) && Storage::disk('s3')->exists($old)) {
                        Storage::disk('s3')->delete($old);
                    }
                } catch (\Exception $e) { /* ignore deletion errors */ }
                $mainImage = Storage::disk('s3')->putFile('playbook', $request->file("meta.sections.$idx.main_image_file"));
            }
            $data = [
                'section_title'=>$s['title'] ?? null,
                'section_subtitle'=>$s['subTitle'] ?? null,
                'section_sort_order'=>$s['sort_order'] ?? null,
                'mainImage'=>$mainImage,
                'columns'=>json_encode($columns ?? []),
                'is_active'=>($validated['is_active'] ?? 1),'updated_at'=>now()
            ];
            if ($key && $existing->has($key)) Playbook::where('section_key',$key)->update($data); else { $data['section_key']=$key; $data['created_at']=now(); Playbook::insert($data); }
        }
//        dd($submittedKeys, $existing->keys(),
//            Playbook::where(function($q) use($submittedKeys){
//                $q->whereNull('section_key')->orWhereNotIn('section_key',$submittedKeys);
//            })->get()
//        );
        Playbook::where(function($q) use($submittedKeys){
            $q->whereNull('section_key')->orWhereNotIn('section_key',$submittedKeys);
        })->update(['is_active'=>0]);
        return back()->with('success','Playbook updated successfully.');
    }

    private function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
            'meta' => ['nullable', 'array'],
            'meta.*' => ['nullable'],
            'meta.sections' => ['nullable', 'array'],
            'meta.sections.*.id' => ['nullable', 'string', 'max:255'],
            'meta.sections.*.title' => ['nullable', 'string', 'max:255'],
            'meta.sections.*.subTitle' => ['nullable', 'string', 'max:255'],
            'meta.sections.*.sort_order' => ['nullable', 'integer'],
            'meta.sections.*.mainImage' => ['nullable', 'string'],
            'meta.sections.*.main_image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:10240'],
            'meta.sections.*.columns' => ['nullable', 'array'],
            'meta.sections.*.columns.*.heading' => ['nullable', 'string', 'max:255'],
            'meta.sections.*.columns.*.source' => ['nullable', 'string', 'max:255'],
            'meta.sections.*.columns.*.sort_order' => ['nullable', 'integer'],
            'meta.sections.*.columns.*.boxes' => ['nullable', 'array'],
            'meta.sections.*.columns.*.boxes.*.heading' => ['nullable', 'string', 'max:255'],
            'meta.sections.*.columns.*.boxes.*.content' => ['nullable', 'string'],
            'meta.sections.*.columns.*.boxes.*.footerText' => ['nullable', 'string', 'max:255'],
            'meta.sections.*.columns.*.boxes.*.hasIcon' => ['nullable', 'boolean'],
            'meta.sections.*.columns.*.boxes.*.icon' => ['nullable', 'string'],
            'meta.sections.*.columns.*.boxes.*.icon_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:10240'],
            'meta.sections.*.columns.*.indicators' => ['nullable', 'array'],
            'meta.sections.*.columns.*.indicators.*.progress' => ['nullable', 'string', 'max:50'],
            'meta.sections.*.columns.*.indicators.*.text' => ['nullable', 'string', 'max:255'],
            'meta.sections.*.columns.*.list' => ['nullable', 'array'],
            'meta.sections.*.columns.*.list.*.title' => ['nullable', 'string', 'max:255'],
            'meta.sections.*.columns.*.list.*.text' => ['nullable', 'string'],
        ];
    }
}

