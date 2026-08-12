<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Video extends Model
{
    protected $fillable = [
        'course_id',
        'title',
        'description',
        'upload_id',
        'asset_id',
        'playback_id',
        'active_session_token',
        'expires_at',
        'status',
        'duration',
        'free' ,
        'views_count',
       
    ];

    // داخل موديل Video.php
public function course()
{
    return $this->belongsTo(Course::class, 'course_id'); // تأكد من وجود المفتاح الأجنبي
}
    public function comments()
    {
        return $this->morphMany(Comment::class, 'commentable');
    }   


public function quizzes()
{
    return $this->hasOne(Quiz::class);
}
// داخل ملف App\Models\Video.php

public function lessonProgress()
{
    // الفيديو الواحد له سجلات تقدم متعددة (hasMany)
    return $this->hasMany(LessonProgress::class, 'video_id');
}

}