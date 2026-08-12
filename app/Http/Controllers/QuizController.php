<?php

namespace App\Http\Controllers;

use App\Http\Resources\QuizResource;
use App\Models\Order;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\Video;
use Illuminate\Http\Request;
use App\Services\QuizService;
use Illuminate\Support\Facades\Auth;


class QuizController extends Controller
{
    protected  QuizService $quizService;


    public function __construct(QuizService $service) {
        $this->quizService = $service;
    }

    public function create(Request $request) {
        $validated = $request->validate([
            'video_id' => 'required|exists:videos,id',
            'title' => 'required|string|max:255',
            'passing_score' => 'required|integer|min:0|max:100',
            'questions' => 'required|array|min:1',
            'questions.*.text' => 'required|string|max:1000',
            'questions.*.options' => 'required|array|min:2',
            'questions.*.options.*.text' => 'required|string|max:255',
            'questions.*.options.*.is_correct' => 'required|boolean',
        ]);
      
        $video=Video::find($validated['video_id']);
        if(!$video){
            return response()->json(['error'=>'vedio is not found']);
        }
        if($video->quizzes()->exists() ){
            return response()->json(['error'=>'this video already has a quiz']);
        }
         $teacher = Auth::guard('teacher')->user();
        if (!$teacher) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }
        $course=$video->course ;
         if (
            (int) $course->teacher_id !== (int) $teacher->id
            || $course->status !== 'publish'
           
        ) {
            return response()->json(['error' => 'Unauthorized operation'], 403);
        }
        

        $quiz = $this->quizService->createFullQuiz($validated);

        return response()->json(['message' => 'Quiz created successfully', 'quiz_id' => $quiz->id], 201);
    }

   public function submit(Request $request, $id) {
    // 1. التحقق من المدخلات
    $validated = $request->validate([
        'answers' => 'required|array', 
    ]);

    $student = Auth::guard('student')->user();
    $quiz = Quiz::with('questions.options')->find($id);
    
    if (!$quiz) {
        return response()->json(['error' => 'Quiz not found'], 404);
    }

    // 2. التحقق من الدفع
    $order = Order::where('user_id', $student->id)
        ->whereHas('items', function ($query) use ($quiz) {
            $query->where('course_id', $quiz->video->course_id);
        })
        ->where('status', 'paid')
        ->first();

    if (!$order) {
        return response()->json(['error' => 'Unauthorized: You have not purchased this course'], 403);
    }

    // 3. استدعاء الخدمة
    $result = $this->quizService->evaluateAttempt($id, $validated['answers'], $student->id);

    // 4. التحقق: هل النتيجة هي JsonResponse (أي خطأ من الخدمة)؟
    if ($result instanceof \Illuminate\Http\JsonResponse) {
        return $result; // إرجاع الخطأ كما هو (400 أو 404)
    }

    // 5. إذا وصلت هنا، يعني أن النتيجة مصفوفة (نجاح)
    return response()->json([
        'total_questions' => $result['total_questions'],
        'correct_answers' => $result['correct_answers'],
        'final_score'     => $result['final_score'],
        'passed'          => $result['passed']
    ]);
}
    public function show($id) 
{

 
    $quiz=Quiz::with('questions.options')->find($id);
    if (!$quiz) {
        return response()->json(['error' => 'Quiz not found'], 404);
    }
    $video=$quiz->video ;
    $course=$video->course ;
     $teacher = Auth::guard('teacher')->user();
        if (!$teacher) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }
          if (
            (int) $course->teacher_id !== (int) $teacher->id
            || $course->status !== 'publish'
           
        ) {
            return response()->json(['error' => 'Unauthorized operation'], 403);
        }


        if(!$quiz){
          return response()->json(["error"=>" this quiz is not found"]);
        }


    // إرجاع البيانات عبر الـ Resource المصمم لإخفاء الإجابات
    return response()->json($quiz);
}
// في Controller
public function updateQuizInfo(Request $request, $id) {
    $request->validate([
        'title' => 'sometimes|required|string|max:255',
        'passing_score' => 'sometimes|required|integer|min:0|max:100',
    ]);
    $quiz = Quiz::find($id);
    if (!$quiz) {
        return response()->json(['error' => 'Quiz not found'], 404);
    }
    $teacher = Auth::guard('teacher')->user();
    if (!$teacher || (int) $quiz->video->course->teacher_id !== (int) $teacher->id || $quiz->video->course->status !== 'publish') {
        return response()->json(['error' => 'Unauthorized operation'], 403);
    }
    $quiz->title = $request->title ?? $quiz->title;
    $quiz->passing_score = $request->passing_score ?? $quiz->passing_score;
    $quiz->save();
    return response()->json(['message' => 'Quiz info updated']);
}
public function update(Request $request, $question_id) {
    $request->validate([
        'text' => 'sometimes|required|string|max:1000',
        'options' => 'sometimes|required|array|min:2',
        'options.*.text' => 'required_with:options|string|max:255',
        'options.*.is_correct' => 'required_with:options|boolean',
    ]);
    $question = Question::find($question_id);
    if (!$question) {
        return response()->json(['error' => 'Question not found'], 404);
    }
    if(!$request->has('text') && !$request->has('options')) {
        return response()->json(['error' => 'No data provided for update'], 400);
    }
  
    $teacher = Auth::guard('teacher')->user();
    if (!$teacher || (int) $question->quiz->video->course->teacher_id !== (int) $teacher->id || $question->quiz->video->course->status !== 'publish') {
        return response()->json(['error' => 'Unauthorized operation'], 403);
    }
    $question->update(['text' => $request->text]);
    
    // إذا كنت تريد تحديث الخيارات أيضاً
    if ($request->has('options')) {
        $question->options()->delete(); // أو استخدم logic للـ update/create
        $question->options()->createMany($request->options);
    }
    return response()->json(['message' => 'Question updated']);
}
public function addQuestion(Request $request, $quiz_id) {
    $request->validate([
        'text' => 'required|string|max:1000',
        'options' => 'required|array|min:2',
        'options.*.text' => 'required|string|max:255',
        'options.*.is_correct' => 'required|boolean',
    ]);
    $quiz = Quiz::find($quiz_id);
    $teacher = Auth::guard('teacher')->user();
    if (!$teacher || (int) $quiz->video->course->teacher_id !== (int) $teacher->id || $quiz->video->course->status !== 'publish') {
        return response()->json(['error' => 'Unauthorized operation'], 403);
    }
    if (!$quiz) {
        return response()->json(['error' => 'Quiz not found'], 404);
    }

    $question = $quiz->questions()->create(['text' => $request->text]);
    
    // إضافة الخيارات
    if ($request->has('options')) {
        $question->options()->createMany($request->options);
    }
    return response()->json(['message' => 'Question added', 'question_id' => $question->id]);
}

public function destroy($id) {
    $quiz = Quiz::find($id);
    if (!$quiz) {
        return response()->json(['error' => 'Quiz not found'], 404);
    }

    $video = $quiz->video;
    $course = $video->course;
    $teacher = Auth::guard('teacher')->user();

    if (!$teacher || (int) $course->teacher_id !== (int) $teacher->id || $course->status !== 'publish') {
        return response()->json(['error' => 'Unauthorized operation'], 403);
    }

    $this->quizService->deleteQuiz($quiz);

    return response()->json(['message' => 'Quiz deleted successfully'], 200);
}
public function getQuizPerVedio($id) {
    $video = Video::find($id);
    if (!$video) {
        return response()->json(['error' => 'Video not found'], 404);   
    }
    $quiz=Quiz::with('questions.options')->where('video_id',$id)->first();
    if (!$quiz) {
        return response()->json(['error' => 'Quiz not found for this video'], 404);
    }

    $video = $quiz->video;
    $course = $video->course;
    $student = Auth::guard('student')->user();

 $order=Order::where('user_id', $student->id)
        ->whereHas('items', function ($query) use ($course) {
            $query->where('course_id', $course->id);
        })
        ->where('status', 'paid')
        ->first();
        if (!$order) {
            return response()->json(['error' => 'Unauthorized: You have not purchased this course'], 403);
        }

    // إرجاع البيانات عبر الـ Resource المصمم لإخفاء الإجابات
    return new QuizResource($quiz);
   
}

}