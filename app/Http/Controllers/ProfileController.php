<?php

namespace App\Http\Controllers;

use App\Models\Profile;
use App\Models\Teacher;
use App\Models\TeacherProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Models\User;


class ProfileController extends Controller
{
    public function TeacherProfile(Request $request)
{
    $request->validate([
        'First_name' => 'nullable|string|max:255',
        'Last_name' => 'nullable|string|max:255',   
        'major_name' => 'nullable|string|max:255',
        'image_path' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        'aboutMe' => 'nullable|string|max:1000',
    ]);

    $teacher = Auth::guard('teacher')->user();
    $profile = TeacherProfile::where('teacher_id', $teacher->id)->first();
    
    // 1. معالجة الصورة (إذا وُجدت)
    $imagePath = $profile ? $profile->image_path : null;
    
    if ($request->hasFile('image_path')) {
        // حذف القديمة إذا وجدت
        if ($profile && $profile->image_path) {
            Storage::disk('public')->delete(str_replace('storage/', '', $profile->image_path));
        }
        
        // تخزين الجديدة
        $path = $request->file('image_path')->store('teacher_profiles', 'public');
        $imagePath = 'storage/' . $path;
    }

    // 2. تحديث أو إنشاء البروفايل
    $teacherProfile = TeacherProfile::updateOrCreate(
        ['teacher_id' => $teacher->id], // شرط البحث
        [
            'major_name' => $request->input('major_name', $profile->major_name ?? null),
            'image_path' => $imagePath,
            'aboutMe' => $request->input('aboutMe', $profile->aboutMe ?? null),
        ]
    );
    

    if($request->has('First_name') || $request->has('Last_name')) {
        Teacher::where('id', $teacher->id)->update([
            'First_name' => $request->input('First_name', $teacher->First_name),
            'Last_name' => $request->input('Last_name', $teacher->Last_name),
        ]);
           
    }


    return response()->json([
        'status' => true,
        'data' => $teacherProfile
    ]);
}
    public function getTeacherProfile()
    {
        $teacher = Auth::guard('teacher')->user();
        $teachers = Teacher::with('profile')->where('id', $teacher->id)->first();

        if (!$teachers) {
            return response()->json(['message' => 'Profile not found'], 404);
        }

        return response()->json([
            'status' => true,
            'data' => $teachers 
        ]);
    }

    // student profile
    public function createOrUpdateProfile(Request $request)
    {
        $request->validate([
            'major_name' => 'nullable|string|max:255',
            'image_path' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'aboutMe' => 'nullable|string|max:1000',
        ]);
        $student = Auth::guard('student')->user();
        $profile=Profile::where('user_id', $student->id)->first();
        if($request->hasFile('image_path')){
            $imagePath = "storage/".$request->file('image_path')->store('student_profiles', 'public');
            ;
        }
        else {
           $imagePath=null ;
        }
        if (!$profile) {    


            $studentProfile = Profile::create([
                'user_id' => $student->id,
                'major_name' => $request->major_name,
                'image_path' => $imagePath,
                'aboutMe' => $request->aboutMe,
            ]);
        } else {
            if($profile->image_path && $request->hasFile('image_path')){
                // Delete the old image if it exists
                Storage::disk('public')->delete(str_replace('storage/', '', $profile->image_path));
            }
            $profile->update([
                'major_name' => $request->major_name,
                'image_path' => $imagePath,
                'aboutMe' => $request->aboutMe,
            ]);
            $studentProfile = $profile;
        }

        return response()->json([
            'status' => true,
            'data' => $studentProfile
        ]);
    }
    public function updateUser(Request $request)
    {
        $request->validate([
            'First_name' => 'nullable|string|max:255',
            'Last_name' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255|unique:users,email,' . Auth::guard('student')->id(),
        ]);
        $student = Auth::guard('student')->user();
        $user=User::where('id',$student->id)->first();  
    
            $user->update([
            'First_name' => $request->input('First_name', $user->First_name),
            'Last_name' => $request->input('Last_name', $user->Last_name),
            'email' => $request->input('email', $user->email),
        ]);
        return response()->json([
            'status' => true,
            'data' => $user
        ]);




      


   
}
}