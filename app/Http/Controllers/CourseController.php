<?php

namespace App\Http\Controllers;

use App\CourseService;
use App\Http\Requests\CourseRequest;
use App\Jobs\DeleteCourseVideosJob;
use App\Models\Course;
use App\Models\Evaluation;
use App\Models\Order;

use App\Models\Setting;
use App\Models\Teacher;
use Illuminate\Http\Request;
use App\Services\SectionService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Services\MuxService;

class CourseController extends Controller
{
    protected CourseService $courseService;
    protected SectionService $sectionService;
    protected MuxService $mux;

    public function __construct(CourseService $courseService , SectionService $sectionService, MuxService $mux)
    {
        $this->courseService = $courseService;
        $this->sectionService = $sectionService;
        $this->mux = $mux;
    }
    public function create(CourseRequest $request)
    {
        
        $request->validated();
        if(!$request->section_id && !$request->new_section_name){
            return response()->json(['message' => 'Either section_id or new_section_name is required'], 400);
        }
        if($request->section_id && $request->new_section_name){
            return response()->json(['message' => 'Both section_id and new_section_name cannot be provided at the same time'], 400);
        }
        if($request->new_section_name){
            $sections = [
                'name' => $request->new_section_name,
                'status' => 'inactive',
            ];
        }
        
        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = "storage/" . $request->file('image')->store('course_images', 'public');

            $course = $this->courseService->create($request->only('title', 'description', 'price','discount','section_id','level') + ['image' => $imagePath], $sections ?? null);
        }
        else {
             $course = $this->courseService->create($request->only('title', 'description', 'price','discount','section_id','level'), $sections ?? null);
        }


        return response()->json([
            'status' => true,
            'message' => 'Course created successfully',
            'data' => $course
        ]);
    }
    public function publish(int $courseId)
    {
        $result = $this->courseService->updateStatusToPublish($courseId);
        $sectionId = $this->courseService->find($courseId)->section_id;
        $this->sectionService->updateStatusToActive($sectionId);
        if ($result) {
            return response()->json(['message' => 'Course published successfully'], 200);
        } else {
            return response()->json(['message' => 'Course not found'], 404);
        }
    }
    public function reject(int $courseId)
    {
        $result = $this->courseService->updateStatusToReject($courseId);
        if ($result) {
            return response()->json(['message' => 'Course rejected successfully'], 200);
        } else {
            return response()->json(['message' => 'Course not found'], 404);
        }
    }
    public function getCoursePending(int $courseId)
    {
        $course = $this->courseService->getCoursePending($courseId);
        if ($course) {
            return response()->json(['data' => $course], 200);
        } else {
            return response()->json(['message' => 'Course not found'], 404);
        }
    }
    public function getCoursePublished(int $courseId)   
    {
        $course = $this->courseService->getCoursePublished($courseId);
        if ($course) {
            return response()->json(['data' => $course], 200);
        } else {
            return response()->json(['message' => 'Course not found'], 404);
        }
    }
    public function getCourseRejected(int $courseId)
    {           
        $course = $this->courseService->getCourseRejected($courseId);
        if ($course) {
            return response()->json(['data' => $course], 200);
        } else {
            return response()->json(['message' => 'Course not found'], 404);
        }
    }  
    public function getAllCourses()
    {
        $courses = $this->courseService->getAllCourses();
        return response()->json(['data' => $courses], 200);
    }public function Filter(Request $request)
{
    $request->validate([
        'discounted' => 'sometimes|boolean',
        'filter' => 'sometimes|in:newest,top_rated,best_selling',
    ]);

    $query = Course::with(['teacher', 'section', 'evaluations']);

    // 1. فلترة الحسم
    $query->when($request->boolean('discounted'), fn($q) => $q->where('discount', '>', 0));

    // 2. الفلترة والترتيب (باستخدام التجميع للترتيبات)
    $query->when($request->filter === 'newest', 
        fn($q) => $q->where('created_at', '>=', now()->subMonths(2))->orderByDesc('created_at')
    );

    $query->when($request->filter === 'top_rated', function ($q) {
        $q->withAvg('evaluations', 'rating')->orderByDesc('evaluations_avg_rating');
    });

    $query->when($request->filter === 'best_selling', 
        fn($q) => $q->withCount('orders')->orderByDesc('orders_count')
    );

    // إضافة ترتيب افتراضي إذا لم يكن هناك فلتر معين
    if (!$request->has('filter')) {
        $query->orderByDesc('id');
    }

    return response()->json($query->paginate($request->input('per_page', 10)));
}
     public function  search($SectionId, $query){
        $courses = Course::where('section_id', $SectionId)
            ->where('title', 'like', "%$query%")
            ->orWhere('description', 'like', "%$query%")
            ->paginate(10);

        return response()->json($courses);
     }
     public function updateCourse(Request $request, $courseId)
     {
        if($request->status){
            
            return response()->json(['message' => 'Status cannot be updated through this endpoint'], 400);
        }
         $course = $this->courseService->find($courseId);
         if (!$course) {
             return response()->json(['message' => 'Course not found'], 404);
         }

         $request->validate([
             'title' => 'sometimes|required|string|max:255',
             'description' => 'sometimes|nullable|string',
             'price' => 'sometimes|required|numeric|min:0',
             'discount' => 'sometimes|required|numeric|min:0|max:100',
             'section_id' => 'sometimes|exists:sections,id'
         ]);

         if ($request->hasFile('image')) {
            Storage::disk('public')->delete(str_replace('storage/', '', $course->image));
             $imagePath = "storage/". $request->file('image')->store('course_images', 'public');
             $course->image = $imagePath;

         }

         $course->title = $request->input('title', $course->title);
         $course->description = $request->input('description', $course->description);
         $course->price = $request->input('price', $course->price);
         $course->discount = $request->input('discount', $course->discount);
         if ($request->section_id) {
             $course->section_id = $request->input('section_id', $course->section_id);
         }
         $course->save();

         return response()->json([
             'status' => true,
             'message' => 'Course updated successfully',
             'data' => $course
         ]);

 
}
public function getCoursesbyTeacher(Request $request)
{
    $teacherId = auth()->guard('teacher')->id();
    
    if (!$teacherId) {
        return response()->json(['message' => 'Unauthorized'], 401);
    }

    $query = Course::where('teacher_id', $teacherId)
         ->with(['videos' => function($query) {
            $query->select('id', 'course_id', 'title', 'description'); 
        }])
        ->with(['section:id,name']) // لجلب اسم القسم مع الكورس
        ->withCount(['order_items', 'videos'])
        ->withAvg('evaluations', 'rating');

    // الفلترة حسب ID القسم
    if ($request->filled('section_id')) {
        $query->where('section_id', $request->section_id);
    }

    // (اختياري) الفلترة حسب اسم القسم إذا أرسل المستخدم نصاً
    if ($request->filled('section_name')) {
        $query->whereHas('section', function ($q) use ($request) {
            $q->where('name', 'like', '%' . $request->section_name . '%');
        });
    }

    $courses = $query->paginate(10);

    return response()->json(['data' => $courses], 200);
}
public function CourseWithvedio() {
    $teacherId = auth()->guard('teacher')->id();
    
    if (!$teacherId) {
        return response()->json(['message' => 'Unauthorized'], 401);
    } 

    $course = Course::where('teacher_id', $teacherId)
        // نقوم بتحديد الأعمدة المطلوبة داخل مصفوفة العلاقة
        ->with(['videos' => function($query) {
            $query->select('id', 'course_id', 'title', 'description'); 
        }])
        ->with(['section:id,name']) 
        ->withCount(['order_items', 'videos'])
        ->withAvg('evaluations', 'rating')
        ->paginate(10);

    return $course;
}
public function deleteCourse($courseId)
{
    $course = Course::find($courseId);
    if (!$course) {
        return response()->json(['error' => 'Course not found'], 404);
    }

    $teacher = Auth::guard('teacher')->user();
    if (!$teacher || (int) $course->teacher_id !== (int) $teacher->id) {
        return response()->json(['error' => 'Unauthorized'], 403);
    }
      
 
    DeleteCourseVideosJob::dispatch($course->id);


    return response()->json([
        'status' => true,
        'message' => 'Course is being deleted. All videos will be removed from Mux.'
    ]);
}
public  function CountStudentAndCoursePerTeacher()
{
    $teacher = auth()->guard('teacher')->user();
    
    if (!$teacher) {    
        return response()->json(['message' => 'Unauthorized'], 401);
    }
 $courseCount = Course::where('teacher_id', $teacher->id)->where('status', 'publish')->count();
 
    $studentCount = Order::where('status', 'paid')->whereHas('items.course', function ($query) use ($teacher) {
        $query->where('teacher_id', $teacher->id);
    })->count('user_id');

    return response()->json([
        'course_count' => $courseCount,
        'student_count' => $studentCount,
    ]);

}
public function getEvaluationsAndProfitsForTeacher()
{
    $teacherId = auth()->guard('teacher')->id();

    // 1. حساب متوسط التقييمات
    $evaluations = Evaluation::whereHas('course', function ($q) use ($teacherId) {
        $q->where('teacher_id', $teacherId);
    })->avg('rating');

    // 2. حساب إجمالي الأرباح من جدول الطلبات (Orders)
    // نستخدم whereHas للتأكد أن الطلب يحتوي على كورس لهذا الأستاذ
    $totalEarnings = Order::where('status', 'paid')
        ->whereHas('items.course', function ($q) use ($teacherId) {
            $q->where('teacher_id', $teacherId);
        })
        ->sum('total');

    // 3. جلب الإعدادات
    $setting = Setting::first();

    if (!$setting) {
        return response()->json(['error' => 'Setting not found'], 500);
    }

    // 4. حساب الحصص
    $platformShare = $totalEarnings * ($setting->Rate);
    $teacherShare = $totalEarnings - $platformShare;

    return response()->json([
        'average_rating' => (float) number_format($evaluations ?? 0, 1),
        'total_earnings' => (float) $totalEarnings,
        'platform_share' => (float) $platformShare,
        'teacher_share'  => (float) $teacherShare,
    ]);
}
public function BestSellingAndNewCourses()
{
    $teacherId = auth()->guard('teacher')->id();
    
    if (!$teacherId) {
        return response()->json(['message' => 'Unauthorized'], 401);
    }    

    // استعلام الكورسات الأكثر مبيعاً
    $courses = Course::where('teacher_id', $teacherId)
        ->where('status', 'publish')
        ->withCount(['order_items' => function ($query) {
            $query->whereHas('order', function ($q) {
                $q->where('status', 'paid');
            });
        }])
        // شرط: جلب الكورسات التي لديها مبيعات فقط (أكبر من صفر)
        ->having('order_items_count', '>', 0) 
        ->orderByDesc('order_items_count')
        ->take(4)
        ->get();

    // استعلام الكورسات الأحدث (بدون تعديل)
    $newCourses = Course::where('teacher_id', $teacherId)
        ->where('status', 'publish')
        ->orderByDesc('created_at')
        ->take(4)
        ->get();

    return response()->json([
        'best_selling_courses' => $courses,
        'new_courses' => $newCourses,
    ]);
}
public function getCourseByTeacherId($teacherId)
{
    $teacher=Teacher::find($teacherId);
    if (!$teacher) {
        return response()->json(['message' => 'Teacher not found'], 404);
    }
    $course = Course::where('teacher_id', $teacherId)->where('status', 'publish')
 
    ->withCount(['videos'])
    ->withAvg('evaluations', 'rating')
    ->paginate(10)
    ;

    if (!$course) {
        return response()->json(['message' => 'Course not found or does not belong to the teacher'], 404);
    }

    return response()->json(['data' => $course], 200);

  
   
   
}
public function getCourseByStudentId()
{
    $studentId = auth()->guard('student')->id();
    if (!$studentId) {
        return response()->json(['message' => 'Unauthorized'], 401);
    }

    $courses = Course::whereHas('orders', function ($query) use ($studentId) {
        $query->where('user_id', $studentId)->where('status', 'paid');
    })
    ->withCount(['videos'])
    ->withAvg('evaluations', 'rating')
    ->paginate(10);

    return response()->json(['data' => $courses], 200);
}

}