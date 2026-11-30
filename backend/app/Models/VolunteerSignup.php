<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VolunteerSignup extends Model
{
    protected $fillable = ['name', 'email', 'message'];
}
