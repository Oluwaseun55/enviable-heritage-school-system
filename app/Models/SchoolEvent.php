<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SchoolEvent extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'description', 'starts_at', 'venue', 'image', 'is_published'];
    protected $casts = ['starts_at' => 'datetime', 'is_published' => 'boolean'];
}
