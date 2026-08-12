<?php

namespace App\Interfaces;

interface CourseInterface
{
    public function create(array $data);
    public function howCreateCourse($courseId);
    
    public function updateStatusToPublish(int $courseId);
    public function updateStatusToReject(int $courseId);
    public function getCoursePending(int $courseId);
    public function getCoursePublished(int $courseId);
    public function getCourseRejected(int $courseId);
    public function find($courseId);
    
}
