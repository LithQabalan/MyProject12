<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Comment extends Model
{
    protected $fillable = [
        'video_id',
        'commenter_id',
        'commenter_type',
        'content',
        'parent_id',
        'mentions',
    ];

    protected $casts = [
        'mentions' => 'array',
    ];

    public function video()
    {
        return $this->belongsTo(Video::class);
    }

    public function commenter()
    {
        return $this->morphTo();
    }

    // Parent comment (nullable)
    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    // Child replies
    public function children()
    {
        return $this->hasMany(self::class, 'parent_id');
    }
    
  
}

