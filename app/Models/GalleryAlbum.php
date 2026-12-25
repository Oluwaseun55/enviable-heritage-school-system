<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GalleryAlbum extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'session', 'description', 'cover_image', 'images', 'video_url', 'is_published'];
    protected $casts = ['images' => 'array', 'is_published' => 'boolean'];
}
