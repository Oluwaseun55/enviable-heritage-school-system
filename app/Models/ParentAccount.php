<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ParentAccount extends Model
{
    use HasFactory;

    protected $fillable=['name','phone','email','password','is_active'];
    protected $hidden=['password'];
    protected $casts=['is_active'=>'boolean'];
    public function students(){ return $this->belongsToMany(Student::class,'parent_student','parent_account_id','student_id'); }
}
