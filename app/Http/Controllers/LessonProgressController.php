<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Order;
use App\Models\Video;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use App\Models\LessonProgress ;

class LessonProgressController extends Controller
{
     public function update(Request $request)
{
    $request->validate([
        'video_id' => 'required|exists:videos,id',
        'current_timestamp' => 'required|numeric',
    ]);
    $video = Video::with('course')->find($request->video_id);
    
     if (!Gate::forUser(Auth::guard('student')->user())->allows('view', $video->course)) {
        return response()->json(['error' => 'Unauthorized operation'], 403);
    }

    $user = Auth::guard('student')->user();
    $video = Video::find($request->video_id);
    if (!$video) {
        return response()->json(['error' => 'Video not found'], 404);
    }
     if($video->status !== 'ready') {
        return response()->json(['error' => 'Video is not ready for viewing'], 400);
    }
    if($request->current_timestamp >$video->duration) {
        return response()->json(['error' => 'Current timestamp exceeds video duration'], 400);
    }
    if($request->current_timestamp < 0) {
        return response()->json(['error' => 'Current timestamp cannot be negative'], 400);
    }
   
    

    // حساب حالة الاكتمال (مثلاً إذا شاهد 90% من الفيديو)
    $isCompleted = ($request->current_timestamp >= ($video->duration * 0.9));

    // تحديث أو إنشاء سجل التقدم
 $existing = \App\Models\LessonProgress::where([
    'user_id' => $user->id,
    'video_id' => $video->id,
])->first();

$maxTimestamp = max(
    $existing?->current_timestamp ?? 0,
    $request->current_timestamp
);

$progress = \App\Models\LessonProgress::updateOrCreate(
    [
        'user_id' => $user->id,
        'video_id' => $video->id,
    ],
    [
        'current_timestamp' => $maxTimestamp,
        'is_completed' => $isCompleted,
    ]
);

    return response()->json([
        'status' => 'success',
        'is_completed' => $isCompleted,
        'percentage' => ($video->duration > 0) ? ($request->current_timestamp / $video->duration) * 100 : 0
    ]);
}
public function getStudentProgressReportWithEachCourse()
{
    $student = Auth::guard('student')->user();
    
    // 1. جلب الكورسات المدفوعة للطالب
    $orders = Order::where('user_id', $student->id)
        ->where('status', 'paid')
        ->whereHas('items.course', function ($query) {
            $query->where('status', 'publish');
        })
        ->with(['items.course.videos']) 
        ->get();

    // 2. معالجة الكورسات وتحويلها لمصفوفة
    $coursesReport = $orders->pluck('items')->flatten()->map(function ($item) use ($student) {
        $course = $item->course;
        $totalDuration = $course->videos->sum('duration');
        
        $watchedDuration = LessonProgress::where('user_id', $student->id)
            ->whereHas('video', function ($q) use ($course) {
                $q->where('course_id', $course->id);
            })
            ->sum('current_timestamp');

        return [
            'course_title' => $course->title,
            'total_duration' => $totalDuration,
            'watched_duration' => $watchedDuration,
            'completion_percentage' => ($totalDuration > 0) ? ($watchedDuration / $totalDuration) * 100 : 0,
        ];
    });

    // 3. بناء الهيكل النهائي المطلوب
    return [
        'name_user' => $student->First_name . ' ' . $student->Last_name,
        'email_user' => $student->email,
        'courses' => $coursesReport->toArray(), // هنا مصفوفة الكورسات
    ];
}


public function getMyCourses()
{
    $teacher = Auth::guard('teacher')->user();

    $courses = Course::where('teacher_id', $teacher->id)
        ->where('status', 'publish')
        ->with(['videos', 'orders' => function($query) {
            $query->where('status', 'paid');
        }])
        ->get()
        ->map(function ($course) {
            $totalCourseDuration = $course->videos->sum('duration');

            return [
                'course_id' => $course->id,
                'course_title' => $course->title,
                'students' => $course->orders->map(function ($order) use ($course, $totalCourseDuration) {
                    $user = $order->user;
                    
                    $watchedTime = $user->progress()
                        ->whereHas('video', function($q) use ($course) {
                            $q->where('course_id', $course->id);
                        })
                        ->sum('current_timestamp');
                    
                    $percentage = ($totalCourseDuration > 0) ? ($watchedTime / $totalCourseDuration) * 100 : 0;
                    $blocked = \App\Models\Block::where('teacher_id', $course->teacher_id)
                        ->where('user_id', $user->id)
                        ->where('course_id', $course->id)
                        ->exists();
                        if($blocked){
                            $user->is_blocked = true;
                        }else{
                            $user->is_blocked = false;
                        }   
                        

                    return [
                        'student_id' => $user->id,
                        'student_name' => $user->First_name . ' ' . $user->Last_name,
                        'student_email' => $user->email,
                        'is_blocked' => $blocked,
                        'completion_percentage' => min(round($percentage, 2), 100) . '%',
                        
                        // التعديل هنا: الوصول للكورس عبر علاقة items
                        'total_enrolled_courses' => $user->orders()
                            ->where('status', 'paid')
                            ->whereHas('items.course', function($q) {
                                $q->where('status', 'publish');
                            })
                            ->count(),
                    ];
                })
            ];
        });

    return response()->json($courses);
}
} 
