<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Order;
use App\Repository\OrderItemRepository;
use App\Repository\OrderRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Jobs\SendNotificationJob;
use App\Models\financialLog;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Exception;

class OrderService
{
    protected  OrderRepository $orderRepo;
    protected OrderItemRepository $orderItemRepo;
    public function __construct(OrderRepository $orderRepo, OrderItemRepository $orderItemRepo)
    {
        $this->orderRepo = $orderRepo;
        $this->orderItemRepo = $orderItemRepo;
    }
    public function createOrder(int $courseId)
  {
    $course = Course::find($courseId);
    if (!$course) {
        return response()->json(['error' => 'Course not found'], 404);
    }


    $user = Auth::guard('student')->user();

    if (!$user) {
        throw new \Exception('Unauthenticated');
    }

    $hasCourse = Order::where('user_id', $user->id)
        ->where('status', 'paid')
        ->whereHas('items', function ($q) use ($courseId) {
            $q->where('course_id', $courseId);
        })
        ->exists();

    if ($hasCourse) {
        throw new \Exception('You have already purchased this course');
    }if($course->status !== 'publish') {
        return response()->json(['error' => 'This course is not available for purchase'], 400);
    }
   

        $WaitCourse = Order::where('user_id', $user->id)
        ->where('status', 'pending')
        ->whereHas('items', function ($q) use ($courseId) {
            $q->where('course_id', $courseId);
        })
        ->exists();
    if ($WaitCourse) {
        throw new \Exception('You have already an order pending for this course');
    }
     $imagePath = "storage/" . request()->file('image_path')->store('order_images', 'public');
    return DB::transaction(function () use ($user, $course, $imagePath) {
        $order = $this->orderRepo->create([
            'user_id' => $user->id,
            'total' => ($course->price -($course->price * $course->discount / 100)),
            'status' => 'pending',
            'type_of_payment' => request()->input('type_of_payment'),
            'number_of_messages_payment' => request()->input('number_of_messages_payment'),
            'image_path' => $imagePath
        ]);

        $this->orderItemRepo->create([
            'order_id' => $order->id,
            'course_id' => $course->id
        ]);
      
       
        SendNotificationJob::dispatch(
            ['user_id' => $user->id, 'user_type' => 'student'],
            'new_order',
            ['order_id' => $order->id, 'content' =>'طلبك قيد المعالجة'.': ' . $user->First_name ." ".$user->Last_name.'لشراء كورس: ' . $order->items[0]->course->title ],
            'طلب جديد!',
            'سيصلك اشعار عند نجاح العملية  ' . $user->First_name ." ".$user->Last_name.'لشراء كورس: ' . $order->items[0]->course->title
        );
        $admin=User::where('role','admin')->get();
        $admin->chunk(10)->each(function ($chunk) use ($order) {
            foreach ($chunk as $admin) {
                SendNotificationJob::dispatch(
                    ['user_id' => $admin->id, 'user_type' => 'admin'],
                    'new_order',
                    ['order_id' => $order->id, 'content' => 'تم إنشاء طلب جديد من قبل الطالب: ' . $order->user->First_name ." ".$order->user->Last_name.'لشراء كورس: ' . $order->items[0]->course->title ],
                    'طلب جديد!',
                    'تم إنشاء طلب جديد من قبل الطالب: ' . $order->user->First_name ." ".$order->user->Last_name.'لشراء كورس: ' . $order->items[0]->course->title
                );
            }
        });

        return response()->json($order, 201);
    });
}
public function updateStatusToPaid(int $orderId)
{
    $order = $this->orderRepo->getOrderById($orderId);
    if($order->status == 'paid') {
        throw new Exception('Order is already paid');
    }
    $orders_repo = $this->orderRepo->updateStatusToPaid($orderId);
    if (!$orders_repo) {
        throw new Exception('Order not found');
    }
  
 
    $user=$orders_repo->user;
  // استبدل الجزء الخاص بالـ user بهذا:
SendNotificationJob::dispatch(
    ['user_id' => $user->id, 'user_type' => 'student'],
    'order_paid',
    ['order_id' => $orders_repo->id, 'content' => 'تمت عملية الدفع بنجاح. ' . $user->First_name . " " . $user->Last_name . ' لشراء كورس: ' . $orders_repo->items[0]->course->title],
    'تم الدفع!',
    'تمت عملية الدفع بنجاح ' . $user->First_name . " " . $user->Last_name . ' لشراء كورس: ' . $orders_repo->items[0]->course->title
);

// واستبدل الجزء الخاص بالـ teacher بهذا:
$teacher = $orders_repo->items[0]->course->teacher;
SendNotificationJob::dispatch(
    ['user_id' => $teacher->id, 'user_type' => 'teacher'],
    'order_paid',
    ['order_id' => $orders_repo->id, 'content' => 'انضم ' . $user->First_name . " " . $user->Last_name . ' لكورس: ' . $orders_repo->items[0]->course->title],
    'تم الدفع!',
    'تمت عملية الدفع بنجاح ' . $user->First_name . " " . $user->Last_name . ' لشراء كورس: ' . $orders_repo->items[0]->course->title
);  
if($orders_repo->image_path) {
    Storage::disk('public')->delete(str_replace('storage/', '', $orders_repo->image_path));
}

    return $orders_repo;          
}
public function updateStatusToFailed(int $orderId)
{
    $order = $this->orderRepo->getOrderById($orderId);
    if($order->status == 'failed') {
        throw new Exception('Order is already failed');
    }
    $orders_repo = $this->orderRepo->updateStatusToFailed($orderId);
    if (!$orders_repo) {
        throw new Exception('Order not found');
    }
    $user=$orders_repo->user;
    SendNotificationJob::dispatch(       
        ['user_id' => $user->id, 'user_type' => 'student'],
        'order_failed',
        ['order_id' => $orders_repo->id, 'content' =>'فشلت عملية الدفع'.': ' . $user->First_name ." ".$user->Last_name.'لشراء كورس: ' . $orders_repo->items[0]->course->title ],
        'فشل الدفع!',
        'فشلت عملية الدفع ' . $user->First_name ." ".$user->Last_name.'لشراء كورس: ' . $orders_repo->items[0]->course->title
    );   
    if($orders_repo->image_path) {
        Storage::disk('public')->delete(str_replace('storage/', '', $orders_repo->image_path));
    }
   
        
    return $orders_repo; 

}
public function getOrderPending(int $orderId)
{
    return $this->orderRepo->getOrderPending($orderId);
}
public function getOrderPaid(int $orderId)
{
    $order=$this->orderRepo->getOrderPaid($orderId);

    $settings = DB::table('settings')->first();
    if (!$settings) {
        throw new Exception('Settings not found');
    }
    financialLog::create([
        'student_id' => $order->user_id,
        'teacher_id' => $order->items[0]->course->teacher_id,
        'course_id' => $order->items[0]->course_id,
        'amount_paid' => $order->total,
        'admin_commission' => $order->total * $settings->Rate, // Assuming 10% commission
        'teacher_earning' => $order->total * (1 - $settings->Rate), // Assuming teacher gets the rest
    ]);

    return $order;

}
public function getOrderFailed(int $orderId)
{         
    return $this->orderRepo->getOrderFailed($orderId);
}
public function getOrderById(int $orderId)
{
    return $this->orderRepo->getOrderById($orderId);
}   
}