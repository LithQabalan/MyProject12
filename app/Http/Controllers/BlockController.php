<?php

namespace App\Http\Controllers;

use App\Jobs\SendNotificationJob;
use App\Models\Block;
use App\Models\Course;
use App\Models\Order;
use Illuminate\Http\Request;


class BlockController extends Controller
{
    public function blockStudent(Request $request)
{
    $request->validate([
        'student_id' => 'required|exists:users,id',
        'course_id' => 'required|exists:courses,id',
    ]);
    // افترض أنك تجلب الأستاذ من الـ Auth أو العلاقة
    $teacher = auth()->guard('teacher')->user(); // أو الطريقة التي تربط بها المستخدم بالأستاذ

    // تحقق من وجود الأستاذ
    if (! $teacher) {
        return response()->json(['error' => 'لم يتم العثور على الأستاذ.'], 404);
    }
    $course=Course::where('id',$request->course_id)->where('teacher_id',$teacher->id)->first();
    if(!$course){
        return response()->json(['error' => 'هذا الكورس لا ينتمي لهذا الأستاذ.'], 404);
    }
        $order=Order::where('user_id', $request->student_id)->whereHas('items', function ($query) use ($request) {
            $query->where('course_id', $request->course_id);
        })->where('status', 'paid')->first();
        if (!$order) {
            return response()->json(['error' => 'الطالب لم يشترك في هذا الكورس.'], 400);
        }


    
    Block::create([
        'teacher_id' => $teacher->id,
        'user_id' => $request->student_id,
        'course_id' => $request->course_id,
    ]);
    SendNotificationJob::dispatch(
        ['user_id' => $request->student_id, 'user_type' => 'student'],
        'student_blocked',
        ['course_id' => $request->course_id, 'teacher_id' => $teacher->id],
        'تم حظرك من الكورس',
        'تم حظرك من الكورس: ' . $course->title . ' من قبل الأستاذ: ' . $teacher->First_name . " " . $teacher->Last_name
    );

    return response()->json(['message' => 'تم حظر الطالب بنجاح']);
}
public function unblockStudent(Request $request)
{
    $request->validate([
        'student_id' => 'required|exists:users,id',
        'course_id' => 'required|exists:courses,id',
    ]);
    $teacher = auth()->guard('teacher')->user(); // أو الطريقة التي تربط بها المستخدم بالأستاذ
    if (! $teacher) {
        return response()->json(['error' => 'لم يتم العثور على الأستاذ.'], 404);
    }
    $course=Course::where('id',$request->course_id)->where('teacher_id',$teacher->id)->first();
    if(!$course){
        return response()->json(['error' => 'هذا الكورس لا ينتمي لهذا الأستاذ.'], 404);
    }

    // رفع الحظر باستخدام موديل Block مباشرة بدلاً من علاقة غير موجودة
    $deleted = Block::where('teacher_id', $teacher->id)
        ->where('user_id', $request->student_id)
        ->where('course_id', $request->course_id)
        ->delete();

    if (! $deleted) {
        return response()->json(['error' => 'لم يتم العثور على حظر لهذا الطالب.'], 404);
    }
    SendNotificationJob::dispatch(
        ['user_id' => $request->student_id, 'user_type' => 'student'],
        'student_unblocked',
        ['course_id' => $request->course_id, 'teacher_id' => $teacher->id],
        'تم رفع الحظر عنك',
        'تم رفع الحظر عنك من الكورس: ' . $course->title . ' من قبل الأستاذ: ' . $teacher->First_name . " " . $teacher->Last_name
    );


    return response()->json(['message' => 'تم رفع الحظر بنجاح']);
}
    
}
