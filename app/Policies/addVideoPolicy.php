<?php

namespace App\Policies;

use App\CourseService;
use App\Models\Teacher;


class addVideoPolicy
{
    /**
     * Create a new policy instance.
     */
      protected CourseService $courseService;
    public function __construct(CourseService $courseService)
    {
        $this->courseService = $courseService;
    }
    public function addVideo(Teacher $teacher, $courseId)
{
    return ($this->courseService->howCreateCourse($courseId) === $teacher->id&& 
    $this->courseService->isCoursePublished($courseId));
}
}