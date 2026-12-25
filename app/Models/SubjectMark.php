<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubjectMark extends Model
{
    use HasFactory;

    protected $fillable=['student_id','subject_id','term_id','ca1','ca2','note','cbt_objective','theory','exam','total','grade','remark','subject_position','audit'];
    protected $casts=['audit'=>'array'];
    public function student(){ return $this->belongsTo(Student::class); }
    public function subject(){ return $this->belongsTo(Subject::class); }
    public function term(){ return $this->belongsTo(Term::class); }
}
