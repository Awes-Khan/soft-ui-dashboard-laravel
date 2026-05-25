<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Interview;
use App\Models\Section;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InterviewController extends Controller
{
    private Interview $model;

    public function __construct(Interview $interview)
    {
        $this->model = $interview;
    }

    /**
     * GET /api/v1/interviews
     */
    public function index(Request $request): JsonResponse
    {
        $interviews = $this->model->newQuery()
            ->where('is_active', true)
            ->orderBy('created_at', 'desc')
            ->get();

        $section = Section::where('name', 'interview-main')->first();
        // use global helper for media urls
        $urlFor = fn($path) => !empty($path) ? media_url($path, 's3') : null;

        return response()->json([
            'title' => $section->title ?? 'Interviews',
            'content' => $section->content ?? "Explore in-depth interviews with CMOs from the world's top brands to learn how they unlock the power of AI to drive growth for their companies.",
            'background_image' => !empty($section->background_image) ? $urlFor($section->background_image) : null,
            'background_video' => !empty($section->background_video) ? $urlFor($section->background_video) : null,
            'background_image_mobile' => !empty($section->meta['background_image_mobile']) ? $urlFor($section->meta['background_image_mobile']) : null,
            'background_video_mobile' => !empty($section->meta['background_video_mobile']) ? $urlFor($section->meta['background_video_mobile']) : null,
            'interviewData' => $interviews->map(fn(Interview $i) => $this->transformInterview($i))->values()->toArray(),
        ], 200);
    }

    /**
     * Transform interview model into API shape.
     */
    private function transformInterview(Interview $interview): array
    {
        return [
            'img' => $interview->thumbnail ? media_url($interview->thumbnail, 's3') : null,
            'title' => $interview->title,
            'desc' => $interview->description,
            'name' => $interview->name,
            'role' => $interview->designation,
            'url' => $interview->video_url,
        ];
    }


}

