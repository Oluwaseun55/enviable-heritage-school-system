<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReportCard extends Model
{
    use HasFactory;

    protected $fillable=['student_id','term_id','kind','status','released_at','form_master_comment','principal_comment'];
    protected $casts=['released_at'=>'datetime'];
    public function student(){ return $this->belongsTo(Student::class); }
    public function term(){ return $this->belongsTo(Term::class); }
}
