<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ObjectiveQuestion extends Model
{
    use HasFactory;

    protected $fillable=['cbt_exam_id','question','option_a','option_b','option_c','option_d','correct_option','mark','is_active'];
    protected $casts=['is_active'=>'boolean'];
}
