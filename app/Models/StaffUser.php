<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StaffUser extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'username', 'password', 'role', 'title', 'photo', 'must_change_password', 'is_active'];
    protected $hidden = ['password'];
    protected $casts = ['must_change_password' => 'boolean', 'is_active' => 'boolean'];

}
