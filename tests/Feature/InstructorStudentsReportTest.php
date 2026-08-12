<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\LessonProgress;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Teacher;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InstructorStudentsReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_students_report_returns_courses_with_individual_progress()
    {
        $teacher = Teacher::create([
            'First_name' => 'Teacher',
            'Last_name' => 'One',
            'email' => 'teacher@example.com',
            'password' => bcrypt('password'),
            'device_id' => 'device-1',
        ]);

        $section = \App\Models\Section::create([
            'name' => 'Section 1',
            'status' => 'active',
        ]);

        $courseA = Course::create([
            'title' => 'Course A',
            'description' => 'First course',
            'image' => null,
            'price' => 10,
            'teacher_id' => $teacher->id,
            'section_id' => $section->id,
            'status' => 'publish',
        ]);

        $courseB = Course::create([
            'title' => 'Course B',
            'description' => 'Second course',
            'image' => null,
            'price' => 20,
            'teacher_id' => $teacher->id,
            'section_id' => $section->id,
            'status' => 'publish',
        ]);

        $student1 = User::create([
            'First_name' => 'Student',
            'Last_name' => 'One',
            'email' => 'student1@example.com',
            'password' => bcrypt('password'),
            'device_id' => 'device-s1',
        ]);

        $student2 = User::create([
            'First_name' => 'Student',
            'Last_name' => 'Two',
            'email' => 'student2@example.com',
            'password' => bcrypt('password'),
            'device_id' => 'device-s2',
        ]);

        $student3 = User::create([
            'First_name' => 'Student',
            'Last_name' => 'Three',
            'email' => 'student3@example.com',
            'password' => bcrypt('password'),
            'device_id' => 'device-s3',
        ]);

        $videoA1 = Video::create([
            'course_id' => $courseA->id,
            'title' => 'A1',
            'description' => 'A1 desc',
            'duration' => 100,
            'status' => 'uploading',
        ]);

        $videoA2 = Video::create([
            'course_id' => $courseA->id,
            'title' => 'A2',
            'description' => 'A2 desc',
            'duration' => 100,
            'status' => 'uploading',
        ]);

        $videoB1 = Video::create([
            'course_id' => $courseB->id,
            'title' => 'B1',
            'description' => 'B1 desc',
            'duration' => 120,
            'status' => 'uploading',
        ]);

        $videoB2 = Video::create([
            'course_id' => $courseB->id,
            'title' => 'B2',
            'description' => 'B2 desc',
            'duration' => 80,
            'status' => 'uploading',
        ]);

        $order1 = Order::create([
            'user_id' => $student1->id,
            'total' => 30,
            'status' => 'paid',
        ]);

        OrderItem::create(['order_id' => $order1->id, 'course_id' => $courseA->id]);
        OrderItem::create(['order_id' => $order1->id, 'course_id' => $courseB->id]);

        $order2 = Order::create([
            'user_id' => $student2->id,
            'total' => 10,
            'status' => 'paid',
        ]);

        OrderItem::create(['order_id' => $order2->id, 'course_id' => $courseA->id]);

        $order3 = Order::create([
            'user_id' => $student3->id,
            'total' => 20,
            'status' => 'paid',
        ]);

        OrderItem::create(['order_id' => $order3->id, 'course_id' => $courseB->id]);

        LessonProgress::create([
            'user_id' => $student1->id,
            'video_id' => $videoA1->id,
            'current_timestamp' => 100,
            'is_completed' => true,
        ]);

        LessonProgress::create([
            'user_id' => $student1->id,
            'video_id' => $videoA2->id,
            'current_timestamp' => 100,
            'is_completed' => true,
        ]);

        LessonProgress::create([
            'user_id' => $student1->id,
            'video_id' => $videoB1->id,
            'current_timestamp' => 60,
            'is_completed' => false,
        ]);

        LessonProgress::create([
            'user_id' => $student2->id,
            'video_id' => $videoA1->id,
            'current_timestamp' => 50,
            'is_completed' => false,
        ]);

        LessonProgress::create([
            'user_id' => $student3->id,
            'video_id' => $videoB1->id,
            'current_timestamp' => 120,
            'is_completed' => true,
        ]);

        Sanctum::actingAs($teacher, [], 'teacher');

        $response = $this->getJson('/api/teacher/students-report');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'name',
                    'email',
                    'coursesCount',
                    'overallProgress',
                    'courses' => [
                        '*' => [
                            'id',
                            'title',
                            'description',
                            'progress',
                            'totalDuration',
                            'watchedDuration',
                        ],
                    ],
                ],
            ],
        ]);

        $responseData = $response->json('data');
        $this->assertCount(3, $responseData);

        $student1Report = collect($responseData)->firstWhere('email', $student1->email);
        $this->assertNotNull($student1Report);
        $this->assertEquals(2, $student1Report['coursesCount']);
        $this->assertEquals('65%', $student1Report['overallProgress']);

        $courseAReport = collect($student1Report['courses'])->firstWhere('id', $courseA->id);
        $courseBReport = collect($student1Report['courses'])->firstWhere('id', $courseB->id);

        $this->assertEquals('100%', $courseAReport['progress']);
        $this->assertEquals('30%', $courseBReport['progress']);

        $student2Report = collect($responseData)->firstWhere('email', $student2->email);
        $this->assertEquals(1, $student2Report['coursesCount']);
        $this->assertEquals('25%', $student2Report['overallProgress']);

        $student3Report = collect($responseData)->firstWhere('email', $student3->email);
        $this->assertEquals(1, $student3Report['coursesCount']);
        $this->assertEquals('60%', $student3Report['overallProgress']);
    }
}
