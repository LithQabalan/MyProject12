<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Notification;
use Illuminate\Support\Facades\Auth;

class NotificationsController extends Controller
{
    public function index(Request $request)
    {
        // determine auth guard type by route middleware; try student then teacher
        $user = Auth::guard('student')->user() ?? Auth::guard('teacher')->user();
        if (!$user) return response()->json(['error' => 'Unauthenticated'], 401);

        $notifications = Notification::where('user_id', $user->id)
            ->where('user_type', $user instanceof \App\Models\Teacher ? 'teacher' : 'student')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json($notifications);
    }

    public function markRead(Request $request, $id)
    {
        $user = Auth::guard('student')->user() ?? Auth::guard('teacher')->user();
        if (!$user) return response()->json(['error' => 'Unauthenticated'], 401);

        $notification = Notification::where('id', $id)
            ->where('user_id', $user->id)
            ->first();
        if (!$notification) return response()->json(['error' => 'Not found'], 404);

        $notification->is_read = true;
        $notification->save();

        return response()->json(['status' => 'ok']);
    }
    public function markAllRead(Request $request)
    {
        $user = Auth::guard('student')->user() ?? Auth::guard('teacher')->user();
        if (!$user) return response()->json(['error' => 'Unauthenticated'], 401);

        Notification::where('user_id', $user->id)
            ->where('user_type', $user instanceof \App\Models\Teacher ? 'teacher' : 'student')
            ->update(['is_read' => true]);

        return response()->json(['status' => 'ok']);
    }
    public function delete(Request $request, $id)
    {
        $user = Auth::guard('student')->user() ?? Auth::guard('teacher')->user();
        if (!$user) return response()->json(['error' => 'Unauthenticated'], 401);

        $notification = Notification::where('id', $id)
            ->where('user_id', $user->id)
            ->first();
        if (!$notification) return response()->json(['error' => 'Not found'], 404);

        $notification->delete();

        return response()->json(['status' => 'ok']);
    }
    public function deleteAll(Request $request)
    {
        $user = Auth::guard('student')->user() ?? Auth::guard('teacher')->user();
        if (!$user) return response()->json(['error' => 'Unauthenticated'], 401);

        Notification::where('user_id', $user->id)
            ->where('user_type', $user instanceof \App\Models\Teacher ? 'teacher' : 'student')
            ->delete();

        return response()->json(['status' => 'ok']);
    }
    public function getNotificationNotRead(Request $request)
    {
        $user = Auth::guard('student')->user() ?? Auth::guard('teacher')->user();
        if (!$user) return response()->json(['error' => 'Unauthenticated'], 401);

        $notReadCount = Notification::where('user_id', $user->id)
            ->where('user_type', $user instanceof \App\Models\Teacher ? 'teacher' : 'student')
            ->where('is_read', false)->paginate(10); 
            $count = $notReadCount->count();

        return response()->json(['unread_count' => $count ,
        'unread_notifications' => $notReadCount 
        
        
        ]);
    }
    public function getLatestFiveNotifications(Request $request)
    {
        $user = Auth::guard('student')->user() ?? Auth::guard('teacher')->user();
        if (!$user) return response()->json(['error' => 'Unauthenticated'], 401);

        $latestNotifications = Notification::where('user_id', $user->id)
            ->where('user_type', $user instanceof \App\Models\Teacher ? 'teacher' : 'student')
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        return response()->json($latestNotifications);
    }
}
