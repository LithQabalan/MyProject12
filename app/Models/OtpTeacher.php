<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OtpTeacher extends Model
{
    protected $fillable = [
        'email',
        'token',
        'otp',
        'expires_at'
    ];
}
