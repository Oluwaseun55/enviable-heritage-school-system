<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TeacherProfile extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'title', 'photo', 'subjects', 'discipline', 'qualification', 'years_of_service', 'message', 'is_active'];
    protected $casts = ['is_active' => 'boolean'];
}
