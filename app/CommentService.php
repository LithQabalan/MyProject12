<?php

namespace App;

use App\Events\CommentCreated;
use App\Models\Comment;
use App\Models\Video;
use App\Repository\CommentRepositry;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Response;

class CommentService
{
    private CommentRepositry $commentRepository;

   public function __construct(CommentRepositry $commentRepository)
    {
      $this->commentRepository = $commentRepository;
    }   
    public function getComments($videoId)
    {
        return $this->commentRepository->getbyVideoId($videoId);
    }
    public function getCommentsForTeacher($videoId)
    {
        return $this->commentRepository->getByVedioIdForTeacher($videoId);
    }
    public function addCommentUser($data)
    {   
        $videoId = Video::find($data['video_id']);
        if(!$videoId){
            return Response::json(['error' => 'Video is not found'], 400);
        }   
        $comment = $this->commentRepository->createComment([
            'video_id' => $data['video_id'],
            'commenter_id' => Auth::guard('student')->id(),
            'commenter_type' => 'student',
            'content' => $data['content'],
            'parent_id' => $data['parent_id'] ?? null,
            'mentions' => $data['mentions'] ?? null,
        ]);
            event(new CommentCreated($comment));

            // build targets: mentions + parent commenter (if any)
            $targets = $comment->mentions ?? [];
            if ($comment->parent_id) {
               
    $parent = \App\Models\Comment::where('id', $comment->parent_id)
                                 ->where('video_id', $data['video_id']) // الشرط السحري
                                 ->first(); 
    if (!$parent) {
        return response()->json(['error' => 'Invalid parent comment for this video'], 400);
    }

}
            

            if (!empty($targets)) {
                (new \App\Services\NotificationService())->notifyUsers(
                    $targets,
                    'comment_created',
                    ['comment_id' => $comment->id, 'video_id' => $comment->video_id, 'content' => $comment->content],
                    'New comment',
                    $comment->content
                );
            }

        return $comment;
    }
     public function addCommentTeacher($data)
    {
        $videoId = Video::find($data['video_id']);
        if(!$videoId){
            return Response::json(['error' => 'Video is not found'], 400);
        }
        $comment = $this->commentRepository->createComment([
            'video_id' => $data['video_id'],
            'commenter_id' => Auth::guard('teacher')->id(),
            'commenter_type' => 'teacher',
            'content' => $data['content'],
            'parent_id' => $data['parent_id'] ?? null,
            'mentions' => $data['mentions'] ?? null,
        ]);
            event(new CommentCreated($comment));

            // build targets: mentions + parent commenter (if any)
            $targets = $comment->mentions ?? [];
            if  ($comment->parent_id) {
            
    $parent = \App\Models\Comment::where('id', $comment->parent_id)
                                 ->where('video_id', $comment->video_id) // الشرط السحري
                                 ->first();
    if (!$parent) {
        return response()->json(['error' => 'Invalid parent comment for this video'], 400);
    }

      
                }
            
            

            if (!empty($targets)) {
                (new \App\Services\NotificationService())->notifyUsers(
                    $targets,
                    'comment_created',
                    ['comment_id' => $comment->id, 'video_id' => $comment->video_id, 'content' => $comment->content],
                    'New comment',
                    $comment->content
                );
            }

        return $comment;
    
        } 
       
    
    // في الـ Service
public function updateComment($commentId, array $data, string $userType)
{
    $comment = Comment::find($commentId);
    if (!$comment) {
        throw new \Exception('Comment not found', 404); // استثناء
    }

    $currentUserId = Auth::guard($userType)->id();
    if ($comment->commenter_id !== $currentUserId || $comment->commenter_type !== $userType) {
        throw new \Exception('Unauthorized', 403); // استثناء
    }

    $comment->update([
        'content' => $data['content'],
        'mentions' => $data['mentions'] ?? $comment->mentions,
    ]);

    return $comment; // أرجع التعليق كـ Object فقط
}
public function deleteComment($commentId, $userType)
{
    $comment = Comment::find($commentId);
    if (!$comment) {
        return response()->json(['error' => 'Comment not found'], 404);
    }   
    $currentUserId = Auth::guard($userType)->id();

    // إذا كان الطالب: لا يحذف إلا تعليقه
    if ($userType === 'student') {
        if ($comment->commenter_id !== $currentUserId || $comment->commenter_type !== 'student') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }
    } 
    // إذا كان الأستاذ: يحذف أي تعليق داخل الفيديو الخاص بالكورس الخاص به
    elseif ($userType === 'teacher') {
        // تأكد أن هذا الأستاذ يملك الكورس الذي ينتمي إليه هذا الفيديو
        if (!$comment->video->course->where(
            'teacher_id', $currentUserId)) {
            return response()->json(['error' => 'Unauthorized: You do not own this course'] , 403);
        }
    }

    return $comment->delete();
}

}