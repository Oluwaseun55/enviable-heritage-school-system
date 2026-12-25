<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Term extends Model
{
    use HasFactory;

    protected $fillable = ['session', 'term', 'starts_on', 'ends_on', 'next_term_begins', 'next_term_ends', 'times_school_opened', 'is_current', 'is_locked'];
    protected $casts = [
        'starts_on' => 'date', 'ends_on' => 'date', 'next_term_begins' => 'date', 'next_term_ends' => 'date',
        'is_current' => 'boolean', 'is_locked' => 'boolean',
    ];
}
