<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Quiz extends Model
{
    protected $fillable = [
        'video_id',
        'title',
        'passing_score',
    ];

    public function video()
    {
        return $this->belongsTo(Video::class);
    }

    public function questions()
    {
        return $this->hasMany(Question::class);
    }
}
