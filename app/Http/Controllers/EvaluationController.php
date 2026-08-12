<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Evaluation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class EvaluationController extends Controller
{
 public function store(Request $request,$courseId)
    {
       $data= $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string', 
        ]);
        
        $course = Course::find($courseId);
        if (!$course) {
            return response()->json(['error' => 'Course not found'], 404);
        }
           if (!Gate::forUser(Auth::guard('student')->user())->allows('view', $course)) {
        return response()->json(['error' => 'Unauthorized'], 403);
    }
        $data['student_id'] = Auth::guard('student')->id();
        $evaluation = Evaluation::where('course_id', $courseId)
            ->where('student_id', $data['student_id'])
            ->first();

        if ($evaluation) {
            return response()->json(['error' => 'Evaluation already exists for this student and course'], 400);
        }
        $data['course_id'] = $courseId;

        $evaluation = Evaluation::create($data);

        return response()->json($evaluation, 201);
    }
    public function getEvaluationsPerCourse($courseId)
    {
        $course = Course::find($courseId)->first();
        if (!$course) {
            return response()->json(['error' => 'Course not found'], 404);
        }
       
        $evaluations = Evaluation::where('course_id', $courseId)->paginate(10);
        $evaluationCount = Evaluation::where('course_id', $courseId)->count();
        $averageRating = Evaluation::where('course_id', $courseId)->avg('rating');

        return response()->json([
            'evaluations' => $evaluations,
            'evaluation_count' => $evaluationCount,
            'average_rating' => $averageRating
        ]);
    }
    public function update(Request $request, $courseId)
    {
        $data = $request->validate([
            
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string', 
        ]);

        $evaluation = Evaluation::where('course_id', $courseId)
            ->where('student_id', Auth::guard('student')->id())
            ->first();

        if (!$evaluation) {
            return response()->json(['error' => 'Evaluation not found'], 404);
        }

        $evaluation->update($data);

        return response()->json($evaluation);
    }
}