<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Playbook extends Model
{
    use HasFactory;

    protected $fillable = [
        'section_key',
        'section_title',
        'section_subtitle',
        'section_sort_order',
        'mainImage',
        'columns',
        'is_active',
    ];

    protected $casts = [
        'columns' => 'array',
        'is_active' => 'boolean',
    ];
}
