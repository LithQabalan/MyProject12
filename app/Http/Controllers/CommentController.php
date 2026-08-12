<?php

namespace App\Http\Controllers;

use App\CommentService;
use App\Models\Block;
use App\Models\Comment ;

use App\Models\Teacher;
use App\Models\User;
use App\Models\Video;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{
    private $service;

    public function __construct(CommentService $service)
    {
        $this->service = $service;
    }

    public function index($videoId)
    {
       
        return response()->json(
            $this->service->getComments($videoId)
        );
    }
      public function getCommentsForTeacher($videoId)
    {
        return response()->json(
            $this->service->getCommentsForTeacher($videoId)
        );
    }
    

   public function storeUser(Request $request, $videoId)
{
    $video = Video::with('course')->find($videoId);
    if (!$video) {
        return response()->json(['error' => 'Video not found'], 404);
    }

    $currentStudent = Auth::guard('student')->user();
    $course = $video->course;
    $blocked = Block::where('teacher_id', $course->teacher_id)
        ->where('user_id', $currentStudent->id)
        ->where('course_id', $course->id)
        ->first();

        if ($blocked) {
            return response()->json(['error' => 'You are blocked from commenting on this course'], 403);
        }

    if (!Gate::forUser($currentStudent)->allows('view', $video->course)) {
        return response()->json(['error' => 'Unauthorized'], 403);
    }

    $request->validate([
        'content' => 'required|string',
        'parent_id' => 'nullable|exists:comments,id',
        
        'mentions' => [
            'nullable',
            'array',
            function ($attribute, $value, $fail) {
                $seen = [];
                foreach ($value as $mention) {
                    $id = $mention['commenter_id'] ?? '';
                    $type = $mention['commenter_type'] ?? '';
                    $key = "{$type}-{$id}";
                    if (in_array($key, $seen)) {
                        $fail("لا يمكن الإشارة لنفس الشخص أكثر من مرة.");
                        return;
                    }
                    $seen[] = $key;
                }
            }
        ],

        'mentions.*.commenter_id' => [
            'required_with:mentions',
            'integer',
            function ($attribute, $value, $fail) use ($request, $video, $currentStudent) {
                $index = str_replace('mentions.', '', str_replace('.commenter_id', '', $attribute));
                $type = $request->input("mentions.$index.commenter_type");

                // 1. منع الطالب من الإشارة لنفسه
                if ($type === 'student' && $value == $currentStudent->id) {
                    return $fail("لا يمكنك الإشارة لنفسك.");
                }

                // 2. التحقق من المعلم
                if ($type === 'teacher') {
                    if ($value != $video->course->teacher_id) {
                        return $fail("لا يمكنك الإشارة لهذا المعلم.");
                    }
                } 
                // 3. التحقق من طالب آخر
                elseif ($type === 'student') {
                    $isPurchased = \App\Models\User::where('id', $value)
                        ->whereHas('orders', function($q) use ($video) {
                            $q->where('status', 'paid')
                              ->whereHas('items', function($sub) use ($video) {
                                  $sub->where('course_id', $video->course_id);
                              });
                        })
                        ->exists();

                    if (!$isPurchased) {
                        return $fail("لا يمكنك الإشارة لطالب غير مشترك في هذا الكورس.");
                    }
                }
            },
        ],
        'mentions.*.commenter_type' => 'required_with:mentions|in:student,teacher',
    ]);

    $comment = $this->service->addCommentUser([
        'video_id' => $videoId,
        'content' => $request->input('content'),
        'parent_id' => $request->input('parent_id'),
        'mentions' => $request->input('mentions')
    ]);

    return response()->json($comment);
}
   public function storeTeacher(Request $request, $videoId)
{
    $video = Video::with('course')->find($videoId);
    if (!$video) {
        return response()->json(['error' => 'Video not found'], 404);
    }
    
    $teacher = Auth::guard('teacher')->user();
    if (!$teacher) {
        return response()->json(['error' => 'Unauthenticated'], 401);
    }

    $course = $video->course;
    if ((int) $course->teacher_id !== (int) $teacher->id || $course->status !== 'publish') {
        return response()->json(['error' => 'Unauthorized operation'], 403);
    }

    $request->validate([
        'content' => 'required|string',
        'parent_id' => 'nullable|exists:comments,id',
        
        // منع الإشارة لنفس الشخص مرتين (نفس الـ ID ونفس الـ Type)
        'mentions' => [
            'nullable',
            'array',
            function ($attribute, $value, $fail) {
                $seen = [];
                foreach ($value as $mention) {
                    $id = $mention['commenter_id'] ?? '';
                    $type = $mention['commenter_type'] ?? '';
                    $key = "{$type}-{$id}"; // مفتاح فريد للشخص
                    
                    if (in_array($key, $seen)) {
                        $fail("لا يمكن الإشارة لنفس الشخص مرتين في نفس التعليق.");
                        return;
                    }
                    $seen[] = $key;
                }
            }
        ],

        'mentions.*.commenter_id' => [
            'required_with:mentions',
            'integer',
            function ($attribute, $value, $fail) use ($request, $teacher, $course) {
                $index = str_replace('mentions.', '', str_replace('.commenter_id', '', $attribute));
                $type = $request->input("mentions.$index.commenter_type");

                // 1. منع الأستاذ من الإشارة لنفسه
                if ($type === 'teacher' && $value == $teacher->id) {
                    return $fail("لا يمكنك الإشارة لنفسك.");
                }

                // 2. منع الأستاذ من الإشارة لأي أستاذ آخر
                if ($type === 'teacher') {
                    return $fail("لا يمكنك الإشارة لمعلم آخر.");
                }

                // 3. التحقق من أن الطالب مشترك فعلياً في هذا الكورس
                if ($type === 'student') {
                    $isEnrolled = \App\Models\User::where('id', $value)
                        ->whereHas('orders', function($q) use ($course) {
                            $q->where('status', 'paid')
                              ->whereHas('items', function($sub) use ($course) {
                                  $sub->where('course_id', $course->id);
                              });
                        })
                        ->exists();

                    if (!$isEnrolled) {
                        return $fail("لا يمكنك الإشارة لطالب غير مشترك في هذا الكورس.");
                    }
                }
            },
        ],
        'mentions.*.commenter_type' => 'required_with:mentions|in:student,teacher',
    ]);

    $comment = $this->service->addCommentTeacher([
        'video_id' => $videoId,
        'content' => $request->input('content'),
        'parent_id' => $request->input('parent_id'),
        'mentions' => $request->input('mentions')
    ]);

    return response()->json($comment);
}
     public function getReplyPerCommment($comment_id){

    $comment=Comment::find($comment_id);
    if(!$comment){
   return response()->json(['message'=>'this comment is not found']);

    }
    $reply=Comment::where('parent_id',$comment)->paginate(10);
    return $reply ;
}

    public function getCommentHasWaitReply($commentId)
    {
        $comment = Comment::whereNull('parent_id')
            ->orWhereNotNull('parent_id')
            ->where('comment_type', 'teacher')
            ->paginate(10);

        return response()->json($comment);
    }

    // Comments that mention the authenticated teacher
    public function mentionsForTeacher()
    {
        $teacher = Auth::guard('teacher')->user();
        if (!$teacher) return response()->json(['error' => 'Unauthenticated'], 401);
        $comments = Comment::whereJsonContains('mentions', ['commenter_id' => $teacher->id, 'commenter_type' => 'teacher'])
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        $comments->getCollection()->transform(function ($c) {
            $commenterName = null;
            $courseName = null;
            
            if ($c->commenter_id && $c->commenter_type) {
                if ($c->commenter_type === 'student') {
                    $student = User::find($c->commenter_id);
                    if ($student) {
                        $commenterName = trim(($student->First_name ?? '') . ' ' . ($student->Last_name ?? ''));
                    }
                } elseif ($c->commenter_type === 'teacher') {
                    $commenterTeacher = Teacher::find($c->commenter_id);
                    if ($commenterTeacher) {
                        $commenterName = trim(($commenterTeacher->First_name ?? '') . ' ' . ($commenterTeacher->Last_name ?? ''));
                    }
                }
            }
            
            if ($c->video_id) {
                $video = Video::with('course')->find($c->video_id);
                if ($video && $video->course) {
                    $courseName = $video->course->title;
                }
            }
            
            return [
                'id' => $c->id,
                'commenter_name' => $commenterName,
                'course_name' => $courseName,
                'video_id' => $c->video_id,
                'video_title' => $c->video?->title ?? null,
                'comment' => $c->content,
                'created_at' => $c->created_at?->toDateTimeString() ?? null,
            ];
        });

        return response()->json($comments);
    }

    // Comments that mention the authenticated student (user)
    public function mentionsForUser()
    {
        $user = Auth::guard('student')->user();
        if (!$user) return response()->json(['error' => 'Unauthenticated'], 401);
        $comments = Comment::whereJsonContains('mentions', ['commenter_id' => $user->id, 'commenter_type' => 'student'])
            ->with(['video.course'])
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        $comments->getCollection()->transform(function ($c) {
            $commenterName = null;
            $courseName = null;
            
            if ($c->commenter_id && $c->commenter_type) {
                if ($c->commenter_type === 'student') {
                    $student = User::find($c->commenter_id);
                    if ($student) {
                        $commenterName = trim(($student->First_name ?? '') . ' ' . ($student->Last_name ?? ''));
                    }
                } elseif ($c->commenter_type === 'teacher') {
                    $commenterTeacher = Teacher::find($c->commenter_id);
                    if ($commenterTeacher) {
                        $commenterName = trim(($commenterTeacher->First_name ?? '') . ' ' . ($commenterTeacher->Last_name ?? ''));
                    }
                }
            }
            
            if ($c->video_id) {
                $video = Video::with('course')->find($c->video_id);
                if ($video && $video->course) {
                    $courseName = $video->course->name;
                }
            }
            
            return [
                'id' => $c->id,
                'commenter_name' => $commenterName,
                'course_name' => $courseName,
                'video_id' => $c->video_id,
                'video_title' => $c->video?->title ?? null,
                'comment' => $c->content,
                'created_at' => $c->created_at?->toDateTimeString() ?? null,
            ];
        });

        return response()->json($comments);
    }
    public function updateComment(Request $request, $commentId)
    {
        $request->validate([
            'content' => 'required|string',
            'mentions' => 'nullable|array',
            'mentions.*.commenter_id' => [
                'required_with:mentions',
                'integer',
                function ($attribute, $value, $fail) use ($request) {
                    $index = str_replace('mentions.', '', str_replace('.commenter_id', '', $attribute));
                    $type = $request->input("mentions.$index.commenter_type");
                    if ($type === 'teacher' && !Teacher::where('id', $value)->exists()) {
                        $fail("Teacher with id {$value} not found.");
                    }
                    if ($type === 'student' && !User::where('id', $value)->exists()) {
                        $fail("Student with id {$value} not found.");
                    }
                },
            ],
            'mentions.*.commenter_type' => 'required_with:mentions|in:student,teacher',
        ]);

        try {
        $userType = Auth::guard('student')->check() ? 'student' : (Auth::guard('teacher')->check() ? 'teacher' : null);
        
        $updatedComment = $this->service->updateComment($commentId, [
            'content' => $request->input('content'),
            'mentions' => $request->input('mentions')
        ], $userType);

        return response()->json($updatedComment, 200);

    } catch (\Exception $e) {
        // هنا يتم التقاط الخطأ (سواء 404 أو 403) وإرجاع استجابة JSON صحيحة
        return response()->json(['error' => $e->getMessage()], $e->getCode() ?: 500);
    }
        
    }
    public function deleteComment($commentId)
    {
        $userType = Auth::guard('student')->check() ? 'student' : (Auth::guard('teacher')->check() ? 'teacher' : null);
        if (!$userType) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }
          
        $result = $this->service->deleteComment($commentId, $userType);

        if ($result === false) {
            return response()->json(['error' => 'Unauthorized or comment not found'], 403);
        }

        return response()->json(['message' => 'Comment deleted successfully']);
    }
}