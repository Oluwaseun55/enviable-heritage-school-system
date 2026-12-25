<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Prefect extends Model
{
    use HasFactory;

    protected $fillable = ['session', 'name', 'post', 'photo', 'interests', 'ambition', 'story', 'is_current'];
    protected $casts = ['is_current' => 'boolean'];
}
