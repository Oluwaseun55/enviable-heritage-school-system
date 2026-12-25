<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SchoolClass extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'wing', 'stage', 'department', 'class_teacher_id', 'is_active'];
    protected $casts = ['is_active' => 'boolean'];

    public function students() { return $this->hasMany(Student::class, 'school_class_id'); }
    public function subjects() { return $this->belongsToMany(Subject::class, 'class_subject'); }
}
