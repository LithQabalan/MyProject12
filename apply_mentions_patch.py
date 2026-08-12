from pathlib import Path
p = Path(r'c:\Users\Laith qabalan\Desktop\Projec12\app\Http\Controllers\CommentController.php')
s = p.read_text(encoding='utf-8')
start_marker = '// Comments that mention the authenticated teacher'
if start_marker not in s:
    raise SystemExit('start marker not found')
start = s.index(start_marker)
# find the end of class '}' from the end
end = s.rfind('}\n')
if end == -1:
    end = len(s)
# new block
new_block = '''// Comments that mention the authenticated teacher
    public function mentionsForTeacher()
    {
        $teacher = Auth::guard('teacher')->user();
        if (!$teacher) return response()->json(['error' => 'Unauthenticated'], 401);

        $comments = Comment::whereJsonContains('mentions', ['commenter_id' => $teacher->id, 'commenter_type' => 'teacher'])
            ->with(['video.course', 'commenter'])
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        $comments->getCollection()->transform(function ($c) {
            return [
                'id' => $c->id,
                'name' => $c->commenter?->name ?? ($c->commenter?->first_name ?? null),
                'course_name' => $c->video?->course?->name ?? null,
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
            ->with(['video.course', 'commenter'])
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        $comments->getCollection()->transform(function ($c) {
            return [
                'id' => $c->id,
                'commenter_name' => $c->commenter?->name ?? ($c->commenter?->first_name ?? null),
                'course_name' => $c->video?->course?->name ?? null,
                'video_id' => $c->video_id,
                'video_title' => $c->video?->title ?? null,
                'comment' => $c->content,
                'created_at' => $c->created_at?->toDateTimeString() ?? null,
            ];
        });

        return response()->json($comments);
    }
}
'''
# replace from start to end
new_s = s[:start] + new_block
p.write_text(new_s, encoding='utf-8')
print('patched')
