<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CbtExam extends Model
{
    use HasFactory;

    protected $fillable = ['title','kind','school_class_id','subject_id','term_id','objective_count','duration_minutes','objective_max','starts_at','ends_at','is_published'];
    protected $casts = ['starts_at'=>'datetime','ends_at'=>'datetime','is_published'=>'boolean'];
    public function schoolClass(){ return $this->belongsTo(SchoolClass::class,'school_class_id'); }
    public function subject(){ return $this->belongsTo(Subject::class); }
    public function term(){ return $this->belongsTo(Term::class); }
    public function questions(){ return $this->hasMany(ObjectiveQuestion::class); }
    public function attempts(){ return $this->hasMany(CbtAttempt::class); }
}
