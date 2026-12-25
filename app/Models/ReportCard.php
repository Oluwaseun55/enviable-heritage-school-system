<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReportCard extends Model
{
    use HasFactory;

    protected $fillable=['student_id','term_id','kind','status','released_at','reprinted_at','form_master_comment','principal_comment','attendance','ratings','promoted_to','teacher_observation','verification_code'];
    protected $casts=['released_at'=>'datetime','reprinted_at'=>'datetime','attendance'=>'array','ratings'=>'array'];
    public function student(){ return $this->belongsTo(Student::class); }
    public function term(){ return $this->belongsTo(Term::class); }
}
