<?php

namespace App;

use App\Jobs\SendNotificationJob;
use App\Models\Course;
use App\Models\Section;
use App\Models\User;
use App\Repository\CourseRepositry;

class CourseService
{
    /**
     * Create a new class instance.
     */
    protected CourseRepositry $courseRepository;

    public function __construct(CourseRepositry $courseRepository)
    {
        $this->courseRepository = $courseRepository;
    }
    public function create(array $data, array $sections = null)
    {
     if ($sections) {
       
           $section=Section::create($sections);
        }
        else {
            $section = Section::find($data['section_id']);
        }
        $data['section_id'] = $section->id;
        User::where('role','admin')->chunk(100, function ($students) use ($data, $section) {
            foreach ($students as $student) {
                SendNotificationJob::dispatch(
                    ['user_id' => $student->id, 'user_type' => 'admin'],
                    'new_course',
                    [ 
                    'course_title' => $data['title'], 'section_name' => $section->name],
                    'كورس جديد!',
                    'كورس بحاجة لمراجعة وقبول أو رفض: ' . $data['title'] . ' في قسم ' . $section->name
                );
            }
        });


        return $this->courseRepository->create($data);
    }
    public function updateStatusToPublish(int $courseId)
    {
             

         $this->courseRepository->updateStatusToPublish($courseId);   
        $course = Course::find($courseId);
    
    // إرسال الإشعار للطلاب
    User::where('email_verified_at', '!=', null)->where('role', 'user')->chunk(100, function ($students) use ($course) {
        foreach ($students as $student) {
            SendNotificationJob::dispatch(
                ['user_id' => $student->id, 'user_type' => 'student'],
                'new_course',
                ['course_id' => $course->id, 'content' => 'تم إضافة كورس جديد: ' . $course->title. 'من قبل الإستاذ ' . $course->teacher->First_name ." ".$course->teacher->Last_name.'في قسم ' . $course->section->name ],
                'كورس جديد!',
                'تم إضافة كورس جديد باسم ' . $course->title
            );
        }
    });   
    sendNotificationJob::dispatch(
        ['user_id' => $course->teacher->id, 'user_type' => 'teacher'],
        'course_published',
        ['course_id' => $course->id, 'status' => 'published'],
        'تغيير حالة الكورس',
        'تم نشر كورسك: ' . $course->title
    );
    return true; 

}

    public function updateStatusToReject(int $courseId)
    {
        $this->courseRepository->updateStatusToReject($courseId);     
       $course = Course::find($courseId);
         sendNotificationJob::dispatch(
            ['user_id' => $course->teacher->id, 'user_type' => 'teacher'],
            'course_rejected',
            ['course_id' => $course->id, 'status' => 'rejected'],
            'تغيير حالة الكورس',
            'تم رفض كورسك: ' . $course->title
        );
        return true;  
    }
    public function howCreateCourse($courseId)
    {
        return $this->courseRepository->howCreateCourse($courseId);       
    }
    public function isCoursePublished($courseId)
    {
        $course = $this->courseRepository->find($courseId);
        return $course && $course->status === 'publish';
    }
    public function find($courseId)
    {
        return $this->courseRepository->find($courseId);
    }
    public function getCoursePending(int $courseId)
    {
        return $this->courseRepository->getCoursePending($courseId);
    }
    public function getCoursePublished(int $courseId)
    {
        return $this->courseRepository->getCoursePublished($courseId);  
    }
    public function getCourseRejected(int $courseId)
    {
        return $this->courseRepository->getCourseRejected($courseId);  
    }
    public function getAllCourses()
    {
        return $this->courseRepository->getAllCourses();
    }


}