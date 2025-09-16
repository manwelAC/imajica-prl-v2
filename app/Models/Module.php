<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Module extends Model
{
    use HasFactory;

    protected $fillable = [
        'category', 'title', 'description', 'video_path', 'video_titles', 'thumb_path', 'quiz'
    ];

    protected $casts = [
        'quiz' => 'array',
        'video_path' => 'array',
        'video_titles' => 'array',
    ];
}
