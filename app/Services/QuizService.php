<?php

namespace App\Services;

use App\Models\Quiz;
use Illuminate\Support\Facades\DB;

class QuizService
{
   public function createFullQuiz(array $data) {
        return DB::transaction(function () use ($data) {
            $quiz = Quiz::create($data);

            foreach ($data['questions'] as $qData) {
                $question = $quiz->questions()->create(['text' => $qData['text']]);
                $question->options()->createMany($qData['options']);
            }
            return $quiz;
        });
    }public function updateFullQuiz($quiz, array $data)
{
    return DB::transaction(function () use ($quiz, $data) {
        
        // 1. تحديث البيانات الأساسية (نستخدم only لاستخراج ما يهمنا فقط)
        $quiz->update(array_intersect_key($data, array_flip(['title', 'passing_score'])));

        // 2. التحقق من وجود المفتاح قبل الوصول إليه
        if (array_key_exists('questions', $data)) {
            
            // حذف الأسئلة القديمة (تأكد أن الـ Model فيه $quiz->questions()->delete())
            $quiz->questions()->delete(); 

            // إضافة الأسئلة الجديدة
            foreach ($data['questions'] as $qData) {
                $question = $quiz->questions()->create([
                    'text' => $qData['text']
                ]);

                // التأكد من وجود الخيارات قبل إنشائها
                if (!empty($qData['options'])) {
                    $question->options()->createMany($qData['options']);
                }
            }
        }

        return $quiz->fresh();
    });
}
    public function deleteQuiz(Quiz $quiz) {
        return DB::transaction(function () use ($quiz) {
            foreach ($quiz->questions as $question) {
                $question->options()->delete();
                $question->delete();
            }
            $quiz->delete();
        });
    }
   

    // تصحيح الاختبار وحساب النتيجة
 public function evaluateAttempt($quizId, array $userAnswers, $userId) 
{
    $quiz = Quiz::with('questions.options')->find($quizId);
    if (!$quiz) {
        return response()->json(["message" => "Quiz not found"], 404);
    }

    $questions = $quiz->questions;
    $totalQuestions = $questions->count();
    
    if ($totalQuestions === 0) {
        return response()->json(["message" => "No questions in this quiz"], 400);
    }

    // التحقق من أن الأسئلة المجاب عنها مطابقة تماماً لأسئلة الاختبار
    $validQuestionIds = $questions->pluck('id')->toArray();
    $userAnsweredIds = array_keys($userAnswers);

    if (count(array_diff($userAnsweredIds, $validQuestionIds)) > 0 || count(array_diff($validQuestionIds, $userAnsweredIds)) > 0) {
        return response()->json(["message" => "Invalid question IDs provided"], 400);
    }

    $correctAnswers = 0;

    foreach ($questions as $question) {
        // 1. جلب كل الـ IDs للخيارات التابعة لهذا السؤال فقط
        $validOptionIds = $question->options->pluck('id')->toArray();
        
        // 2. جلب الخيار الذي اختاره الطالب لهذا السؤال
        $userSelectedOptionId = $userAnswers[$question->id] ?? null;

        // 3. التحقق: هل الخيار الذي أرسله الطالب ينتمي لهذا السؤال؟
        if (!in_array($userSelectedOptionId, $validOptionIds)) {
            return response()->json(["message" => "Invalid option ID provided for question ID: " . $question->id], 400);
        }

        // 4. الحساب
        $correctOption = $question->options->where('is_correct', true)->first();
        if ($correctOption && $userSelectedOptionId == $correctOption->id) {
            $correctAnswers++;
        }
    }

    $finalScore = ($correctAnswers / $totalQuestions) * 100;

    return [
        'total_questions' => $totalQuestions,
        'correct_answers' => $correctAnswers,
        'final_score'     => $finalScore,
        'passed'          => $finalScore >= $quiz->passing_score,
    ];
}
}