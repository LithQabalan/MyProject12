<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TeacherProfile extends Model
{
    protected $fillable = [
        'teacher_id',
        'major_name',
        'image_path',
        'aboutMe',
    ];

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }
}
