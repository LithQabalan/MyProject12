<?php

namespace App\Repository;

use App\Interfaces\CourseInterface;
use App\Models\Course;
use Illuminate\Support\Facades\Auth;

class CourseRepositry implements CourseInterface
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }
    public function create(array $data)
    {
        $data['teacher_id'] = Auth::guard('teacher')->id();
        return Course::create($data);
    }
    public function updateStatusToPublish(int $courseId)
    {
        $course = Course::find($courseId);          
        if (!$course) {
            return false;
        }
        if ($course->status == 'publish') {
            return response()->json(['message' => 'Course is already published.'], 400);
        }
        $course->status = 'publish';
        $course->save();
        return true;
    }
    public function updateStatusToReject(int $courseId)
    {
        $course = Course::find($courseId);
        if (!$course) {
            return false;
        }
        if ($course->status == 'reject') {
            return response()->json(['message' => 'Course is already rejected.'], 400);
        }
        $course->status = 'reject';
        $course->save();
        return true;
    }
        public function howCreateCourse($courseId)
        {
            $course = Course::find($courseId);
            if (!$course) {
                return null;
            }
            return $course->teacher_id;
        }       
    public function find($courseId)
    {
        return Course::find($courseId);     
    }
    public function getCoursePending(int $courseId)
    {
        return Course::where('id', $courseId)->where('status', 'pending')->paginate(10);
    }
    public function getCoursePublished(int $courseId)
    {
        return Course::where('id', $courseId)->where('status', 'publish')->paginate(10);
    }
    public function getCourseRejected(int $courseId)
    {
        return Course::where('id', $courseId)->where('status', 'reject')->paginate(10);
    }
    public function getCourseById(int $courseId)
    {
        return Course::where('id', $courseId)->first();
    }   
    public function getAllCourses()
    {
        return Course::where('status', 'publish')->paginate(10);
    }
    
}
