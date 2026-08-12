<?php

namespace App\Policies;


use App\Models\Course;
use App\Models\Teacher;
use App\Models\User;


class VideoPolicy
{
public function addVideo(Teacher $teacher, Course $course): bool
{
    return (int) $course->teacher_id === (int) $teacher->id
        && $course->status === 'publish';
}

public function view(User $user, Course $course)
{
    return $user->orders()
        ->where('status', 'paid')
        ->whereHas('items', function ($q) use ($course) {
            $q->where('course_id', $course->id);
        })
        ->exists();
}
}
