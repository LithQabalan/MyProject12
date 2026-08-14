<?php

namespace App\Http\Controllers;

use App\Models\Course;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Section;
use App\Models\Setting;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AdminController extends Controller
{
    public function Statistics()
    {
        $totalStudents = User::count();
        $totalCourses = \App\Models\Course::where('status', 'publish')->count();
        $totalTeachers = \App\Models\Teacher::count();
        $activeUsers = User::whereHas('orders', function ($query) {
            $query->where('status', 'paid');
        })->count();
        $inactiveUsers = User::whereDoesntHave('orders', function ($query) {
            $query->where('status', 'paid');
        })->count();


        return response()->json([
            'total_students' => $totalStudents,
            'total_courses' => $totalCourses,
            'total_teachers' => $totalTeachers,
            'active_users' => $activeUsers,
            'inactive_users' => $inactiveUsers,
        ]);
    }



    public function SectionComparison()
    {
        $currentMonth = Carbon::now()->month;
        $currentYear = Carbon::now()->year;

        $lastMonth = Carbon::now()->subMonth()->month;
        $lastYear = Carbon::now()->subMonth()->year;

        $sections = Section::where('status', 'active')
            ->withCount([
                'courses as courses_current_month_count' => function ($query) use ($currentMonth, $currentYear) {
                    $query->where('status', 'publish');
                },
                'courses as courses_last_month_count' => function ($query) use ($lastMonth, $lastYear) {
                    $query->where('status', 'publish')->whereMonth('created_at', '<=', $lastMonth)
                        ->whereYear('created_at', '<=', $lastYear);
                }
            ])
            ->paginate(10);

        return response()->json($sections);
    }
    public function StudentActiveOrNot()
    {
        $activeUsers = User::whereHas('orders', function ($query) {
            $query->where('status', 'paid');
        })->count();
        $inactiveUsers = User::whereDoesntHave('orders', function ($query) {
            $query->where('status', 'paid');
        })->count();

        return response()->json([
            'active_users' => $activeUsers,
            'inactive_users' => $inactiveUsers,
        ]);
    }
    public function  ResentFiveEvent()
    {

        $recentEvents = \Spatie\Activitylog\Models\Activity::latest()->take(5)->get();
        return response()->json($recentEvents);
    }
    public function LatestCourses()
    {
        $latestCourses = \App\Models\Course::with('teacher')->where('status', 'publish') // إزالة المسافة الزائدة
            ->withCount(['orders as Number_of_students' => function ($query) { // إضافة أقواس المصفوفة
                $query->where('status', 'paid');
            }])
            ->latest()
            ->take(1)
            ->get();

        return response()->json($latestCourses);
    }
    public function OrderPending()
    {
        $pendingOrders = \App\Models\Order::where('status', 'pending')->count();


        $coursePendingOrders = \App\Models\Course::where('status', 'pending')->count();

        return response()->json([
            'course_pending_orders' => $pendingOrders,
            'teacher_pending_orders' => $coursePendingOrders
        ]);
    }


    // student Dashboard
public function StudentDetails($id)
{
    // جلب الطالب مع طلباته والعناصر والكورسات والفيديوهات
    $student = User::with(['orders.items.course.videos'])->find($id);

    if (!$student) {
        return response()->json(['message' => 'Student not found'], 404);
    }

    $allEnrolledCourses = [];
    $completedCoursesList = [];
    $completedCount = 0;

    // حلقة تمر على الطلبات
    foreach ($student->orders as $order) {
        // حلقة إضافية تمر على العناصر داخل الطلب الواحد
        foreach ($order->items as $item) {
            $course = $item->course;
            if (!$course || $course->status !== 'publish') continue;

            $totalVideos = $course->videos->count();
            
            $completedVideos = $student->progress()
                ->whereIn('video_id', $course->videos->pluck('id'))
                ->where('is_completed', true)
                ->count();

            $isCompleted = ($totalVideos > 0 && $completedVideos == $totalVideos);
            $percentage = ($totalVideos > 0) ? round(($completedVideos / $totalVideos) * 100, 2) : 0;

            $courseData = [
                'course_id' => $course->id,
                'course_name' => $course->title, // تأكدت أنك تستخدم title كما في كودك
                'progress_percentage' => $percentage . '%',
                'is_completed' => $isCompleted
            ];

            $allEnrolledCourses[] = $courseData;

            if ($isCompleted) {
                $completedCoursesList[] = $courseData;
                $completedCount++;
            }
        }
    }
    
    $status = $student->orders()->where('status', 'paid')->exists() ? 'active' : 'inactive';

    return response()->json([
        'personal_info' => [
            'id' => $student->id,
            'name' => $student->First_name . ' ' . $student->Last_name,
            'email' => $student->email,
            'status' => $status ,
        ],
        'activity_summary' => [
            'total_enrolled_courses' => count($allEnrolledCourses),
            'completed_courses_count' => $completedCount,
            'incomplete_courses_count' => count($allEnrolledCourses) - $completedCount,
        ],
        'enrolled_courses' => $allEnrolledCourses,
        'completed_courses' => $completedCoursesList,
    ]);
}
//  teacher Dashboard
public function getTeacherWithSearchAndFilter(Request $request){
  $query = Teacher::query()
                ->withCount(['courses as courses_count' => function ($query) {
            $query->where('status', 'publish');
        }])->whereNotNull('email_verified_at'); // 1. جلب المدرسين الذين تم التحقق من بريدهم الإلكتروني

    // 2. البحث (الاسم والبريد)
    if ($request->filled('search')) {
        $term = $request->search;
        $query->where(function ($q) use ($term) {
            $q->where('First_name', 'like', "%{$term}%")
              ->orWhere('Last_name', 'like', "%{$term}%")
              ->orWhere('email', 'like', "%{$term}%");
        });
    }

    // 3. الفلترة حسب عدد الكورسات (مثلاً: المدرسين الذين لديهم أكثر من 5 كورسات)
    if ($request->filled('min_courses')) {
        $query->having('courses_count', '>=', $request->min_courses);
    }
    
    // فلترة الحد الأقصى (مثلاً: المدرسين الذين لديهم أقل من 10 كورسات)
    if ($request->filled('max_courses')) {
        $query->having('courses_count', '<=', $request->max_courses);
    }

    // 4. التقسيم (Pagination)
    return $query->paginate(10);
   
    
}
public function getPerformanceStats($teacherId)
{
    // 1. عدد الكورسات المباعة (Paid Orders)
    // نتبع المسار: OrderItem -> Course -> Teacher
    $soldCoursesCount = \App\Models\OrderItem::whereHas('course', function ($q) use ($teacherId) {
            $q->where('teacher_id', $teacherId);
        })
        ->whereHas('order', function ($q) {
            $q->where('status', 'paid');
        })->count();

    // 2. التفاعل = إجمالي عدد التعليقات
    // نحسب التعليقات المرتبطة بفيديوهات الكورسات التابعة للمدرس
    $totalEngagement = \App\Models\Comment::whereHas('video.course', function ($q) use ($teacherId) {
            $q->where('teacher_id', $teacherId);
        })->count();

    // 3. نسبة إتمام الكورسات (متوسط المتوسطات مع استبعاد الكورسات الفارغة)
    $courses = \App\Models\Course::where('teacher_id', $teacherId)
        ->with(['videos.lessonProgress']) // جلب البيانات دفعة واحدة لسرعة الأداء
        ->get();

    // نحسب نسبة كل كورس على حدة
    $completionRates = $courses->map(function ($course) {
        $totalDuration = $course->videos->sum('duration');
        
        // إذا كان الكورس فارغاً (لا يوجد فيديوهات)، نرجع null ليتم استبعاده لاحقاً
        if ($totalDuration <= 0) return null;

        $totalProgress = $course->videos->sum(function ($video) {
            return $video->lessonProgress->sum('current_timestamp');
        });

        // نسبة الإتمام للكورس (بحد أقصى 100%)
        return min(($totalProgress / $totalDuration) * 100, 100);
    })->filter(function ($rate) {
        // نستبعد الكورسات التي كانت قيمتها null (أي الفارغة)
        return !is_null($rate);
    });

    // حساب المتوسط النهائي (إذا لم يوجد أي كورس يحتوي فيديوهات، النسبة هي 0)
    $completionRateAvg = $completionRates->isNotEmpty() ? $completionRates->avg() : 0;

    return response()->json([
        'sold_courses_count'    => $soldCoursesCount,
        'total_engagement'      => $totalEngagement,
        'completion_rate_avg'   => round($completionRateAvg, 2) . '%'
    ]);
}
// course Dashboard
public function getCourse(Request $request)
{
$query = \App\Models\Course::query();
            

    // 1. البحث (العنوان)
    if ($request->filled('search')) {
        $term = $request->search;
        $query->where('title', 'like', "%{$term}%");
    }

    // 2. الفلترة حسب الحالة
    if ($request->filled('status')) {
        $query->where('status', $request->status);
    }

    // 3. التقسيم (Pagination)
    return $query->paginate(10);        
}
public function getCourseDetails($id)
{
    // استخدمنا withAvg لجلب التقييم في نفس الاستعلام
    $course = \App\Models\Course::with(['teacher', 'videos'])
        // تصحيح: إضافة أقواس المصفوفة [] هنا
        ->withCount(['order_items as students_count' => function ($query) {
            $query->whereHas('order', function ($q) {
                $q->where('status', 'paid');
            });
        }])
        ->withAvg('evaluations', 'rating') // استعلام أسرع لجلب المتوسط
        ->find($id);
        if (!$course) {
            return response()->json(['message' => 'Course not found'], 404);
        }

    return response()->json([
        'data' => [
            'id'             => $course->id,
            'title'          => $course->title,
            'description'    => $course->description,
            'price'          => $course->price,
            'teacher_id'     => $course->teacher_id,
            'teacher'        => $course->teacher->First_name . ' ' . $course->teacher->Last_name,
            'students_count' => $course->students_count,
            // سيتم جلب الحقل تلقائياً باسم evaluations_avg_rating
            'rating'         => round($course->evaluations_avg_rating ?? 0, 1), 
            'lessons'        => $course->videos->map(function ($video) {
                return [
                    'id'       => $video->id,
                    'title'    => $video->title,
                    'duration' => $video->duration,
                ];
            }),
        ]
    ]);
}
public function getCourseStatistics($courseId)
{
    // 1. جلب الكورس مع الفيديوهات وسجلات التقدم
    $course = \App\Models\Course::with(['videos.lessonProgress'])
        ->withCount(['order_items as students_count' => function ($query) {
            $query->whereHas('order', function ($q) {
                $q->where('status', 'paid');
            });
        }])
        ->findOrFail($courseId);

    // 2. استخراج الـ asset_id
    $assetIds = $course->videos->pluck('asset_id')->filter()->toArray();

    // 3. جلب دقائق المشاهدة من Mux
    

    // 4. حساب نسبة إتمام الكورس
    $totalDuration = $course->videos->sum('duration');
    $completionRate = 0;

    if ($totalDuration > 0) {
        // استخدمنا هنا (Arrow Function) وهي صياغة أحدث وأقل عرضة لتحذيرات المحرر
        $totalProgress = 0;
        foreach ($course->videos as $video) {
            $totalProgress += $video->lessonProgress->sum('current_timestamp');
        }
        
        $completionRate = min(($totalProgress / $totalDuration) * 100, 100);
    }

    return response()->json([
        'data' => [
            'course_title'           => $course->title,
            'students_count'         => $course->students_count,
            'monthly_watch_minutes'  => round($totalProgress / 60 , 2), // تحويل الثواني إلى دقائق
            'completion_rate'        => round($completionRate, 2) . '%',
        ]
    ]);
}
public function PendingCourses()
{
    $pendingCourses = \App\Models\Course::where('status', 'pending')->paginate(10);
    return response()->json(['pending_courses' => $pendingCourses]);
}


// Route Revenue
public function RevenueStatistics(){
    
    $totalRevenue = \App\Models\FinancialLog::sum('amount_paid');
    $monthlyCurrentRevenue = \App\Models\FinancialLog::whereYear('created_at', now()->year)
        ->whereMonth('created_at', now()->month)
        ->sum('amount_paid');
    $dayCurrentRevenue = \App\Models\FinancialLog::where('status', 'paid')
        ->whereDate('created_at', now()->toDateString())
        ->sum('amount_paid');
        $total_sales = \App\Models\FinancialLog::where('status', 'paid')->count();
        

    return response()->json([
        'total_revenue' => $totalRevenue,
        'monthly_revenue' => $monthlyCurrentRevenue,
        'daily_revenue' => $dayCurrentRevenue,
        'total_sales' => $total_sales,
    ]);
}
public function getRevenueChartData($period = 'daily') 
{
    $query = \App\Models\FinancialLog::query()
        ->where('status', 'paid');

    if ($period === 'monthly') {
        // تجميع حسب الشهر (مثال: 2026-08)
        $query->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as date, SUM(amount_paid) as total")
              ->groupBy('date');
    } else {
        // تجميع حسب اليوم (مثال: 2026-08-02)
        $query->selectRaw("DATE(created_at) as date, SUM(amount_paid) as total")
              ->groupBy('date');
    }

    $results = $query->orderBy('date', 'ASC')->get();

    return response()->json($results);
}
public function getAdminProfitsReport()
{
    // 1. جلب نسبة المنصة من الإعدادات
    $setting = Setting::first();
    $rate = $setting ? $setting->Rate : 0;

    // 2. جلب جميع المدرسين الذين لديهم كورسات منشورة
    $teachers = Teacher::whereHas('courses', function ($q) {
        $q->where('status', 'publish');
    })->get();

    $report = [];

     $paltfrom_share=0 ;
    foreach ($teachers as $teacher) {
        // 3. حساب إجمالي مبيعات كل مدرس
        // الطريقة الصحيحة: نجمع الـ total من جدول Orders للطلبات التي تحتوي على منتجات لهذا المدرس
        // ملاحظة: إذا كان الطلب يحتوي على منتجات لمدرسين آخرين، هذا الكود سيجمع إجمالي الطلب كاملاً.
        // إذا كنت تريد فقط حصة المدرس من إجمالي الطلب، فيجب أن يكون لديك حقل في order_items يمثل سعر الكورس.
        
        $totalEarnings = \App\Models\FinancialLog::where('teacher_id', $teacher->id)->sum('amount_paid');

        // 4. حساب حصة المنصة وحصة الأستاذ
        $platformShare = \App\Models\FinancialLog::where('teacher_id', $teacher->id)->sum('admin_commission')   ;
        $teacherShare = \App\Models\FinancialLog::where('teacher_id', $teacher->id)->sum('teacher_earning');
        $paltfrom_share+=$platformShare ;

        // 5. إضافة البيانات للتقرير
        $report[] = [
            'teacher_id'      => $teacher->id,
            'teacher_name'    => $teacher->First_name . " " . $teacher->Last_name,
            'total_sales'     => (float) $totalEarnings,
            'platform_share'  => (float) $platformShare,
            'teacher_share'   => (float) $teacherShare,
        ];
    }

    return response()->json([
        'platform_rate' => $paltfrom_share,
        'data' => $report
    ]);
}
public function BestSellingCourses()
{
    $bestSellingCourses = \App\Models\Course::withCount(['order_items as students_count' => function ($query) {
        $query->whereHas('order', function ($q) {
            $q->where('status', 'paid');
        });
    }])
    // إضافة هذا السطر لضمان عدم جلب الكورسات التي ليس لديها مبيعات
    ->having('students_count', '>', 0)
    ->orderByDesc('students_count')
    ->take(5)
    ->get();

    return response()->json($bestSellingCourses);
}
 // تأكد من استدعاء هذا في أعلى الملف

public function OrdersPaid(Request $request) 
{
    $order= Order::with(['user'=>function($q) {
        $q->select('id', 'First_name', 'Last_name');
    }, 'items.course'=>function($q) {
        $q->select('id', 'title');
    }])
        ->where('status', 'paid')->orderBy('created_at', 'desc')->paginate(10);
        

        return response()->json($order);

 
  
    
}
//order details


public function getCourses(Request $request)
{
    // 1. نبدأ بـ query لبناء الاستعلام خطوة بخطوة
    $query = Course::query()
        // 2. نجلب العلاقات المطلوبة مع تحديد الأعمدة فقط (Performance Optimization)
        ->with(['teacher:id,First_name,Last_name',]);

    // 3. الفلترة الديناميكية
    if ($request->has('status')) {
        $query->where('status', $request->status);
    }

    // 4. الترتيب والتقسيم
    return $query->orderBy('created_at', 'desc')->paginate(10);
}
// تأكد من استدعاء هذا في أعلى الملف

public function Orders(Request $request) 
{
    // 1. نبدأ الاستعلام (Query)
    $query = \App\Models\Order::query();

    // 2. الفلترة: إذا كان هناك بارامتر اسمه 'status' في الرابط، نطبق الشرط
    if ($request->has('status')) {
        $query->where('status', $request->status);
    }

    // 3. جلب البيانات (Eager Loading)
    $query->with(['user:id,First_name,Last_name', 'items.course:id,title,teacher_id']);

    // 4. الترتيب والتقسيم
    $orders = $query->orderBy('created_at', 'desc')->paginate(10);

    // 5. إعادة تشكيل البيانات (لإخفاء الـ items وإظهار الكورسات مباشرة)
    $orders->getCollection()->transform(function ($order) {
        return [
            'id'         => $order->id,
            'status'     => $order->status, // من الجيد إظهار الحالة للتأكيد
            'user'       => $order->user,
            'courses'    => $order->items->pluck('course'), 
            'created_at' => $order->created_at,
        ];
    });

    return response()->json($orders);
}
public function orderDetails($orderId) // تم تغيير اسم الدالة لـ camelCase
{
    $order = Order::with([
        'user:id,First_name,Last_name', 
        'items.course:id,title,teacher_id'
    ])->find($orderId);

    if (!$order) {
        return response()->json(['message' => 'Order not found'], 404);
    }

     

    return response()->json([
        'id'         => $order->id,
        'status'     => $order->status,
        'user'       => $order->user,
        'items'    => $order->items,
        'created_at' => $order->created_at,
    ]);
}

}