<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'student_id', 'password', 'parent_code', 'school_class_id', 'gender', 'department', 'date_of_birth', 'passport_photo', 'must_change_password', 'is_active'];
    protected $hidden = ['password'];
    protected $casts = ['must_change_password' => 'boolean', 'is_active' => 'boolean', 'date_of_birth' => 'date'];

    public function schoolClass() { return $this->belongsTo(SchoolClass::class, 'school_class_id'); }
    public function subjects() { return $this->belongsToMany(Subject::class, 'student_subject'); }
}
