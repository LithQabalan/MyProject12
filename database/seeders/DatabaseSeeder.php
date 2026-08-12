<?php

namespace Database\Seeders;

// use App\Models\Course;
// use App\Models\Section;
// use App\Models\Teacher;
// use App\Models\User;
// use App\Models\Video;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(AdminSeeder::class);
        // Create 10 student users
        // User::factory(10)->create();

        // // Create a teacher and section
        // $teacher = Teacher::create([
        //     'First_name' => 'Teacher',
        //     'Last_name' => 'One',
        //     'email' => 'teacher@example.com',
        //     'password' => bcrypt('password'),
        // ]);

        // $section = Section::create([
        //     'name' => 'General',
        //     'description' => 'Default section for seeded courses',
        //     'status' => 'active',
        // ]);

        // // Create 3 courses for the teacher
        // for ($i = 1; $i <= 3; $i++) {
        //     $course = Course::create([
        //         'title' => "Sample Course {$i}",
        //         'description' => "This is sample course number {$i}.",
        //         'image' => null,
        //         'price' => 19.99 + $i,
        //         'teacher_id' => $teacher->id,
        //         'section_id' => $section->id,
        //         'status' => 'publish',
        //     ]);

        //     // Create 2 videos per course
        //     for ($j = 1; $j <= 2; $j++) {
        //         Video::create([
        //             'course_id' => $course->id,
        //             'title' => "Course {$i} Video {$j}",
        //             'description' => "Video {$j} for sample course {$i}.",
        //             'status' => 'publish',
        //             'duration' => 120 + ($j * 30),
        //         ]);
         //   }
      //  }
    }
}
