<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Course;
use App\Models\Video;
use App\Services\MuxService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;


class VideoController extends Controller
{
    protected $mux;
  


    public function __construct(MuxService $mux)
    {
        $this->mux = $mux;
      
    }


    public function store(Request $request)
    {
        $request->validate([
            'course_id' => 'required|exists:courses,id',
            'title' => 'required|string',
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:1024'
        ]);

        $teacher = Auth::guard('teacher')->user();
        if (!$teacher) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }
        

        $course = Course::findOrFail($request->course_id);
       
        if (
            (int) $course->teacher_id !== (int) $teacher->id
            || $course->status !== 'publish'
           
        ) {
            return response()->json(['error' => 'Unauthorized operation'], 403);
        }

        // 1. إنشاء الفيديو في قاعدة البيانات
        $video = Video::create([
            'course_id' => $request->course_id,
            'title' => $request->title,
            'description' => $request->description,
            'status' => 'uploading',
            
            

        ]);

        // 2. إنشاء رابط رفع من Mux
        $upload = $this->mux->createUploadUrl();

        // 3. حفظ upload_id
        $video->update([
            'upload_id' => $upload->getId()
        ]);
        

        return response()->json([
            'status' => true,
            'message' => 'Upload link created',
            'data' => [
                'video_id' => $video->id,
                'upload_url' => $upload->getUrl()
            ]
        ]);
    }

    /**
     * عرض فيديو (بيانات فقط)
     */
    public function show($id)
    {

        $video = Video::find($id);
        if (!$video) {
            return response()->json(['error' => 'Video not found'], 404);
        }
        $coures = $video->course;
     
        return response()->json([
            'id' => $video->id,
            'title' => $video->title,
            'description' => $video->description,
            'status' => $video->status ,
            'views_count'=>$video->views_count
            

            

        ]);
    }

    /**
     * رابط المشاهدة (Signed URL)
     */
 public function stream($id)
{
    $video = Video::with('course')->find($id);
     if (!$video) {
        return response()->json(['error' => 'Video not found'], 404);
    }
    if(!$video->free){
    if (!Gate::forUser(Auth::guard('student')->user())->allows('view', $video->course) ) {
        return response()->json(['error' => 'Unauthorized'], 403);
    }
    }
   

    if (!$video->playback_id) {
        return response()->json(['error' => 'Video not ready'], 400);
    }

    $token = Str::random(60);
    $video->increment('views_count');
  
    return response()->json([
        'url' => $this->mux->generateMuxUrl($token, $video->playback_id),
        'expires_in' => 300
    ]);
}
public function getVideosByCourse($courseId)
{
    $course = Course::find($courseId);

    if (!$course) {
        return response()->json(['error' => 'Course not found'], 404);
    }

    // نحدد أعمدة الفيديو في select الأساسي
    // ونحدد أعمدة الكويز داخل دالة with
    $videos = $course->videos()
        ->with(['quizzes' => function($query) {
            $query->select('id', 'video_id', 'title'); // أضف الأعمدة التي تحتاجها من جدول الكويزات
        }])
        ->select(['id', 'course_id', 'title', 'description', 'views_count', 'created_at'])
        ->orderBy('id')
        ->paginate(10);

    return response()->json([
        'data' => $videos
    ], 200);
}
public function update(Request $request, $id)
{
    $video = Video::find($id);
    if (!$video) {
        return response()->json(['error' => 'Video not found'], 404);
    }

    $teacher = Auth::guard('teacher')->user();
    if (!$teacher || (int) $video->course->teacher_id !== (int) $teacher->id) {
        return response()->json(['error' => 'Unauthorized'], 403);
    }

    $request->validate([
        'title' => 'sometimes|required|string',
        'description' => 'sometimes|nullable|string',
        'free' => 'sometimes|boolean'
    ]);

    if ($request->has('title')) {
        $video->title = $request->input('title');
    }
    if ($request->has('description')) {
        $video->description = $request->input('description');
    }
    if ($request->has('free')) {
        $video->free = $request->input('free');
    }

    $video->save();

    return response()->json([
        'status' => true,
        'message' => 'Video updated successfully',
      
    ]);

}
public function destroy($id)
{
    $video = Video::find($id);
    if (!$video) {
        return response()->json(['error' => 'Video not found'], 404);
    }

    $teacher = Auth::guard('teacher')->user();
    if (!$teacher || (int) $video->course->teacher_id !== (int) $teacher->id) {
        return response()->json(['error' => 'Unauthorized'], 403);
    }

    // نسخ الـ asset_id قبل الحذف
    $assetId = $video->asset_id;

    // حذف الفيديو من Mux أولاً (باستخدام الـ asset_id المنسوخ)
    try {
        if ($assetId) {
            $result = $this->mux->deleteAssetFromMux($assetId);
            if (!$result) {
                Log::warning("Failed to delete asset {$assetId} from Mux, but proceeding with database deletion");
            } else {
                Log::info("✅ Successfully deleted asset {$assetId} from Mux");
            }
        } else {
            Log::info("Video {$id} has no asset_id, skipping Mux deletion");
        }
    } catch (\Exception $e) {
        Log::error("Error deleting asset from Mux: " . $e->getMessage());
    }

    // ثم حذف الفيديو من قاعدة البيانات
    $video->delete();

    return response()->json([
        'status' => true,
        'message' => 'Video deleted successfully from both Mux and database'
    ]);
}
public function getVideoByCourseIdForTeacher($courseId)
{
    $teacherId = auth()->guard('teacher')->id();
    
    if (!$teacherId) {
        return response()->json(['message' => 'Unauthorized'], 401);
    }

    $course = Course::where('id', $courseId)
        ->where('teacher_id', $teacherId)
        ->first();

    if (!$course) {
        return response()->json(['message' => 'Course not found or you do not have permission to view it'], 404);
    }

    $videos = $course->videos()->with(['quizzes'=>function($query){
        $query->select('id', 'video_id');
    }])
        ->select([
            'id',
            'course_id',
            'title',
            'description',
            'views_count',
            'free',
            'created_at'
        ])
        ->orderBy('id')
        ->paginate(10);
        $videos->getCollection()->transform(function ($video) {
            return [
                'id' => $video->id,
                'course_id' => $video->course_id,
                'title' => $video->title,
                'description' => $video->description,
                'views_count' => $video->views_count,
                'free' => $video->free,
                'quizzes_id' => $video->quizzes ? $video->quizzes->id : null,
                'created_at' => $video->created_at,
            ];
        }); 

    return response()->json([
        'data' => $videos
    ], 200);
}
public function play($id)
{
    $video = Video::with('course')->find($id);
    if (!$video) {
        return response()->json(['error' => 'Video not found'], 404);
    }

    $teacher = Auth::guard('teacher')->user();
    if (!$teacher || (int) $video->course->teacher_id !== (int) $teacher->id) {
        return response()->json(['error' => 'Unauthorized'], 403);
    }

    if (!$video->playback_id) {
        return response()->json(['error' => 'Video not ready'], 400);
    }

    $token = Str::random(60);
    return response()->json([
        'url' => $this->mux->generateMuxUrl($token, $video->playback_id),
        'expires_in' => 300
    ]);
}
}