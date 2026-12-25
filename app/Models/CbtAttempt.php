<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CbtAttempt extends Model
{
    use HasFactory;

    protected $fillable=['student_id','cbt_exam_id','question_ids','answers','raw_score','scaled_score','status','started_at','submitted_at','expires_at'];
    protected $casts=['question_ids'=>'array','answers'=>'array','started_at'=>'datetime','submitted_at'=>'datetime','expires_at'=>'datetime'];
    public function student(){ return $this->belongsTo(Student::class); }
    public function exam(){ return $this->belongsTo(CbtExam::class,'cbt_exam_id'); }
}
