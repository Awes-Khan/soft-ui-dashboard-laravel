<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Interview extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'name',
        'slug',
        'designation',
        'description',
        'video_url',
        'thumbnail',
        'is_active',
        'meta',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'meta' => 'array',
    ];

    /**
     * Helper to check if this interview is featured for home.
     */
    public function isFeatured(): bool
    {
        return isset($this->meta['featured_home']) && (bool) $this->meta['featured_home'];
    }

    /**
     * Get featured order integer (if any)
     */
    public function featuredOrder(): ?int
    {
        return isset($this->meta['featured_order']) ? intval($this->meta['featured_order']) : null;
    }
}
