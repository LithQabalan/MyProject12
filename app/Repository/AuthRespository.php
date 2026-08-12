<?php

namespace App\Repository;

use App\Interfaces\AuthInterface;

use App\Models\Otp;
use App\Models\OtpTeacher;
use App\Models\Teacher;
use App\Models\User;

class AuthRespository implements AuthInterface
{
   public function createUser(array $data){
    return User::create($data);
   }
   public function findUserByEmail(string $email){
    return User::where('email', $email)->first();
   }
   public function saveOtp(array $data){
    return Otp::create($data);
}
public function updateOtp(string $email, array $data){
    $otp = Otp::where('email', $email)->first();
    if ($otp) {
        $otp->update($data);
        return $otp;
    }
    return null;
}
    public function getOtpByToken(string $token){
     return Otp::where('token', $token)->first();
    }
    public function updateUserDeviceToken(int $userId, ?string $deviceId ){
     $user= User::find($userId);
     $user->device_id = $deviceId;
        $user->save() ;
        return $user;
    }
    public function verifyUser(string $email){
     return User::where('email', $email)->update(['email_verified_at' => now()]);
    }
    public function getOtpByEmail(string $email){
        return Otp::where('email', $email)->first();
    }
      public function getOtpByEmailTeacher(string $email){
        return OtpTeacher::where('email', $email)->first();
    }
    
     public function createTeacher(array $data){    
    return Teacher::create($data);
     }
    public function findTeacherByEmail(string $email){
    return Teacher::where('email', $email)->first();    
    }
    public function saveOtpTeacher(array $data){
    return OtpTeacher::create($data);   
    }
    public function getOtpByTokenTeacher(string $token){
     return OtpTeacher::where('token', $token)->first();
    }
    public function updateUserDeviceTokenTeacher(int $teacherId, ?string $deviceId ){
     $user= Teacher::find($teacherId);
     $user->device_id = $deviceId;
        $user->save() ;
        return $user;   
    }
    public function verifyTeacher(string $email){
     return Teacher::where('email', $email)->update(['email_verified_at' => now()]);    
    }
    public function AcceptTeacher(int $teacherId){
     return Teacher::where('id', $teacherId)->update(['is_accepted' => true]);  
    }
    public function updateOtpTeacher(string $email, array $data){
    $otp = OtpTeacher::where('email', $email)->first();
    if ($otp) {
        $otp->update($data);
        
        return $otp;
    }
    return null;
}
public function deleteUser(int $userId){
    return User::where('id', $userId)->delete();    
}
public function deleteTeacher(int $teacherId){
$teacher=Teacher::where('id', $teacherId)->first();
$otp=OtpTeacher::where('email',$teacher->email)->first();
$teacher->delete();
$otp->delete();
return true ;
}

public function getTeacherWithNumberStudents()
{
    return Teacher::withCount(['courses as total_students' => function ($query) {
        $query->join('order_items', 'courses.id', '=', 'order_items.course_id')
              ->join('orders', 'order_items.order_id', '=', 'orders.id')
              ->where('orders.status', 'paid');
    }])->whereNotNull('email_verified_at')->get();
 
}
public function updateUser(int $userId, array $data){
    $user=User::find($userId);
    $user->update($data);
    return $user;
}
public function updateTeacher(int $teacherId , array $data){
     $user=Teacher::find($teacherId);
    $user->update($data);
    return $user;

}
public function findAdminByEmail(string $email){
    return User::where('email', $email)->where('role', 'admin')->first();   

}

}