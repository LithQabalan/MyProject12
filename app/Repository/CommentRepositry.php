<?php

namespace App\Repository;

use App\Interfaces\CommentInterfaces;
use App\Models\Comment;
use App\Models\Video;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class CommentRepositry implements CommentInterfaces
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        
    }
    public function createComment($data)
    {
        return Comment::create($data);
    }
    public function getbyVideoId($videoId)
    {
        $video = Video::find($videoId);
        if(!$video){
            return response()->json(['error' => 'Video is not found'], 400);
        }
         $video = Video::with('course')->find($videoId);
    
     if (!Gate::forUser(Auth::guard('student')->user())->allows('view', $video->course)) {
        return response()->json(['error' => 'Unauthorized'], 403);
    }
        $comments = Comment::with(['video.course'])
            ->where('video_id', $video->id)
            ->orderBy('id', 'desc')
            ->paginate(10);

        $comments->getCollection()->transform(function ($comment) {
            $commenterName = null;
            $courseName = null;
            
            if ($comment->commenter_id && $comment->commenter_type) {
                if ($comment->commenter_type === 'student') {
                    $student = User::find($comment->commenter_id);
                    if ($student) {
                        $commenterName = trim(($student->First_name ?? '') . ' ' . ($student->Last_name ?? ''));
                    }
                } elseif ($comment->commenter_type === 'teacher') {
                    $teacher = Teacher::find($comment->commenter_id);
                    if ($teacher) {
                        $commenterName = trim(($teacher->First_name ?? '') . ' ' . ($teacher->Last_name ?? ''));
                    }
                }
            }
            
            // Get course name directly from video
            if ($comment->video_id) {
                $video = Video::with('course')->find($comment->video_id);
                if ($video && $video->course) {
                    $courseName = $video->course->name;
                }
            }

            return [
                'id' => $comment->id,
                'commenter_id' => $comment->commenter_id,
                'commenter_type' => $comment->commenter_type,
                'commenter_name' => $commenterName,
                'content' => $comment->content,
                'video_id' => $comment->video_id,
                'course_name' => $courseName,
                'parent_id' => $comment->parent_id,
                'mentions' => $comment->mentions,
                'created_at' => $comment->created_at?->toDateTimeString(),
                'updated_at' => $comment->updated_at?->toDateTimeString(),
            ];
        });

        return $comments;
    }
    public function getByVedioIdForTeacher($videoId)
    {
        $video = Video::find($videoId);
        if(!$video){
            return response()->json(['error' => 'Video is not found'], 400);
        }
         $video = Video::with('course')->find($videoId);
    
     if (!$video->course->teacher_id || $video->course->teacher_id !== Auth::guard('teacher')->user()->id)  {
        return response()->json(['error' => 'Unauthorized'], 403);
    }
        $comments = Comment::with(['video.course'])
            ->where('video_id', $video->id)
            ->orderBy('id', 'desc')
            ->paginate(10);

        $comments->getCollection()->transform(function ($comment) {
            $commenterName = null;
            $courseName = null;
            
            if ($comment->commenter_id && $comment->commenter_type) {
                if ($comment->commenter_type === 'student') {
                    $student = User::find($comment->commenter_id);
                    if ($student) {
                        $commenterName = trim(($student->First_name ?? '') . ' ' . ($student->Last_name ?? ''));
                    }
                } elseif ($comment->commenter_type === 'teacher') {
                    $teacher = Teacher::find($comment->commenter_id);
                    if ($teacher) {
                        $commenterName = trim(($teacher->First_name ?? '') . ' ' . ($teacher->Last_name ?? ''));
                    }
                }
            }
            
            // Get course name directly from video
            if ($comment->video_id) {
                $video = Video::with('course')->find($comment->video_id);
                if ($video && $video->course) {
                    $courseName = $video->course->name;
                }
            }

            return [
                'id' => $comment->id,
                'commenter_id' => $comment->commenter_id,
                'commenter_type' => $comment->commenter_type,
                'commenter_name' => $commenterName,
                'content' => $comment->content,
                'video_id' => $comment->video_id,
                'course_name' => $courseName,
                'parent_id' => $comment->parent_id,
                'mentions' => $comment->mentions,
                'created_at' => $comment->created_at?->toDateTimeString(),

                'updated_at' => $comment->updated_at?->toDateTimeString(),  
            ];
    });
    
        return $comments;
    
    
}
}
