<?php

namespace App\Services;

use App\Http\Requests\ChangePassword;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\RegisterTeacher;
use App\Mail\EmailVerification;

use App\Repository\AuthRespository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

use function Illuminate\Support\now;
use function PHPUnit\Framework\throwException;


class AuthService
{
    /**
     * Create a new class instance.
     */
    public function __construct(private AuthRespository $repo) {}
    public function Register(RegisterRequest $request)
    {
        $data = $request->validated();
        $data['password'] = bcrypt($data['password']);
        $user = $this->repo->createUser($data);
        $otp = rand(100000, 999999);
        $token = Str::random(60);
        $this->repo->saveOtp([
            'email' => $user->email,
            'token' => $token,
            'otp' => Hash::make($otp),
            'expires_at' => now()->addMinutes(15)
        ]);
        Mail::to($user->email)->queue(new EmailVerification($otp));
        return Response()->json([
            'token' => $token,
            'message' => 'sent otp'

        ]);
    }
    public function verifyOtp($request)
    {
        $request->validated();

        $otp = $this->repo->getOtpByToken($request->token);


        if (!$otp) {
            return response()->json([
                'message' => 'Invalid token'
            ], 400);
        }


        if (now()->gt($otp->expires_at)) {
            return response()->json([
                'message' => 'OTP expired'
            ], 400);
        }


        if (!Hash::check($request->otp, $otp->otp)) {
            return response()->json([
                'message' => 'Incorrect OTP'
            ], 400);
        }


        $this->repo->verifyUser($otp->email);

        return response()->json([
            'message' => 'authEmail verified successfully'
        ]);
    }
    public function login(LoginRequest $request)
    {
        $request->validated();
        $user = $this->repo->findUserByEmail($request->email);


        if (!$user) {
            return response()->json([
                'message' => 'invalid email'
            ], 400);
        }

        if (!Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'invalid password'
            ], 400);
        }

        if (!$user->email_verified_at) {
            return response()->json([
                'message' => 'email not verified'
            ], 400);
        }
        if ($user->role == 'admin') {
            return response()->json([
                'message' => 'unauthorized role'
            ], 403);
        }


        if ($user->device_id && $user->device_id !== $request->device_id) {
            return response()->json([
                'message' => 'this account is logged in on another device'
            ], 403);
        }

        if (!$user->device_id) {
            $this->repo->updateUserDeviceToken($user->id, $request->device_id);
        }

        $token = $user->createToken('student_token')->plainTextToken;
        $user->fcm_token = $request->fcm_token;
        $user->save();  

        return response()->json([
            'message' => 'login successful',
            'token' => $token,
        ]);
    }
    public function resetPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email'
        ]);
         

        $user = $this->repo->findUserByEmail($request->email);

        if (!$user) {
            return response()->json([
                'message' => 'invalid email'
            ], 400);
        }
        if(!$user->email_verified_at) {
            return response()->json([
                'message' => 'email not verified'
            ], 400);
        }
        $otp =$this->repo->getOtpByEmail($user->email);
        $expiresAt = $otp->expires_at;
        if ($expiresAt && now()->lt($expiresAt)) {
            $diffInMinutes = now()->diffInMinutes($expiresAt);
            return response()->json([
                'message' => 'OTP already sent. Please wait before requesting a new one. or try again after ' . (int) $diffInMinutes . ' minutes.'
            ], 429);
        }

        $otp = rand(100000, 999999);
        $token = Str::random(60);
       $this->repo->updateOtp($user->email, [
            'token' => $token,
            'otp' => Hash::make($otp),
            'expires_at' => now()->addMinutes(15)
        ]);
        Mail::to($user->email)->queue(new EmailVerification($otp));

        return response()->json([
            'token' => $token,
            'message' => 'sent otp for password reset'
        ]);
    }   
    public function changePassword(ChangePassword $request)
    {
        $request->validated();

        $otp = $this->repo->getOtpByToken($request->token);

        if (!$otp) {
            return response()->json([
                'message' => 'Invalid token'
            ], 400);
        }

        if (now()->gt($otp->expires_at)) {
            return response()->json([
                'message' => 'OTP expired'
            ], 400);
        }

        if (!Hash::check($request->otp, $otp->otp)) {
            return response()->json([
                'message' => 'Incorrect OTP'
            ], 400);
        }

        $user = $this->repo->findUserByEmail($otp->email);
        $user->password = bcrypt($request->new_password);
        $user->save();

        return response()->json([
            'message' => 'Password reset successfully'
        ]);
    }
public function logout(Request $request)
{
    $student = $request->user('student') ?? Auth::guard('student')->user();

    if (!$student) {

        return response()->json([
            'message' => 'Unauthenticated'
        ], 401);
    }

    $this->repo->updateUserDeviceToken($student->id, null);

    $currentToken = $student->currentAccessToken();
    if ($currentToken) {
        $currentToken->delete();
    } else {
        $student->tokens()->delete();
    }

    return response()->json([
        'message' => 'logout successful'
    ]);
}




    

   public function RegisterTeacher(RegisterTeacher $request)
    {
        $data = $request->validated();
        $data['password'] = bcrypt($data['password']);
        $user = $this->repo->createTeacher($data);
        $otp = rand(100000, 999999);
        $token = Str::random(60);
        $this->repo->saveOtpTeacher([
            'email' => $user->email,
            'token' => $token,
            'otp' => Hash::make($otp),
            'expires_at' => now()->addMinutes(15)
        ]);
        Mail::to($user->email)->queue(new EmailVerification($otp));
        return Response()->json([
            'token' => $token,
            'message' => 'sent otp'

        ]);
    }
       public function verifyOtpTeacher($request)
    {
        $request->validated();

        $otp = $this->repo->getOtpByTokenTeacher($request->token);


        if (!$otp) {
            return response()->json([
                'message' => 'Invalid token'
            ], 400);
        }


        if (now()->gt($otp->expires_at)) {
            return response()->json([
                'message' => 'OTP expired'
            ], 400);
        }


        if (!Hash::check($request->otp, $otp->otp)) {
            return response()->json([
                'message' => 'Incorrect OTP'
            ], 400);
        }


        $this->repo->verifyTeacher($otp->email);

        return response()->json([
            'message' => 'authEmail verified successfully'
        ]);
    }
     public function loginTeacher(LoginRequest $request)
    {
        $teacher = $this->repo->findTeacherByEmail($request->email);

        if (!$teacher) {
            return response()->json([
                'message' => 'invalid email'
            ], 400);
        }

        if (!Hash::check($request->password, $teacher->password)) {
            return response()->json([
                'message' => 'invalid password'
            ], 400);
        }

        if (!$teacher->email_verified_at) {
            return response()->json([
                'message' => 'email not verified'
            ], 400);
        }
       


        if ($teacher->device_id && $teacher->device_id !== $request->device_id) {
            return response()->json([
                'message' => 'this account is logged in on another device'
            ], 403);
        }

        if (!$teacher->device_id) {
            $this->repo->updateUserDeviceTokenTeacher($teacher->id, $request->device_id);
        }

        $token = $teacher->createToken('teacher_token')->plainTextToken;
        $teacher->fcm_token = $request->fcm_token;
        $teacher->save();

        return response()->json([
            'message' => 'login successful',
            'id'=>$teacher->id ,
            'token' => $token,
        ]);
    }
       public function resetPasswordTeacher(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:teachers,email'
        ]);

        $user = $this->repo->findTeacherByEmail($request->email);

        if (!$user) {
            return response()->json([
                'message' => 'invalid email'
            ], 400);
        }
        if(!$user->email_verified_at) {
            return response()->json([
                'message' => 'email not verified'
            ], 400);
        }
          $otp =$this->repo->getOtpByEmailTeacher($user->email);
        $expiresAt = $otp->expires_at;
        if ($expiresAt && now()->lt($expiresAt)) {
            $diffInMinutes = now()->diffInMinutes($expiresAt);
            return response()->json([
                'message' => 'OTP already sent. Please wait before requesting a new one. or try again after ' . (int) $diffInMinutes . ' minutes.'
            ], 429);
        }


        $otp = rand(100000, 999999);
        $token = Str::random(60);
       $this->repo->updateOtpTeacher($user->email, [
            'token' => $token,
            'otp' => Hash::make($otp),
            'expires_at' => now()->addMinutes(15)
        ]);
        Mail::to($user->email)->queue(new EmailVerification($otp));

        return response()->json([
            'token' => $token,
            'message' => 'sent otp for password reset'
        ]);
    } 
      public function changePasswordTeacher(ChangePassword $request)
    {
        $request->validated();

        $otp = $this->repo->getOtpByTokenTeacher($request->token);

        if (!$otp) {
            return response()->json([
                'message' => 'Invalid token'
            ], 400);
        }

        if (now()->gt($otp->expires_at)) {
            return response()->json([
                'message' => 'OTP expired'
            ], 400);
        }

        if (!Hash::check($request->otp, $otp->otp)) {
            return response()->json([
                'message' => 'Incorrect OTP'
            ], 400);
        }

        $user = $this->repo->findTeacherByEmail($otp->email);
        $user->password = bcrypt($request->new_password);
        $user->save();

        return response()->json([
            'message' => 'Password reset successfully'
        ]);
    }
    public function logoutTeacher(Request $request)
{
    $teacher = $request->user('teacher') ?? Auth::guard('teacher')->user();

    if (!$teacher) {

        return response()->json([
            'message' => 'Unauthenticated'
        ], 401);
    }

    $this->repo->updateUserDeviceTokenTeacher($teacher->id, null);

    $currentToken = $teacher->currentAccessToken();
    if ($currentToken) {
        $currentToken->delete();
    } else {
        $teacher->tokens()->delete();
    }

    return response()->json([
        'message' => 'logout successful'
    ]);

}
public function deleteAccount(Request $request)
{
    $student = $request->user('student') ?? Auth::guard('student')->user();

    if (!$student) {
        return response()->json([
            'message' => 'Unauthenticated'
        ], 401);
    }

    $this->repo->deleteUser($student->id);

    return response()->json([       
        'message' => 'account deleted successfully'
    ]);
}
public function deleteTeacherAccount(Request $request)
{
    $teacher = $request->user('teacher') ?? Auth::guard('teacher')->user();

    if (!$teacher) {
        return response()->json([
            'message' => 'Unauthenticated'
        ], 401);
    }

    $this->repo->deleteTeacher($teacher->id);

    return response()->json([       
        'message' => 'account deleted successfully'
    ]);
}
public function ResendOtpUser(Request $request)
{
    $request->validate([
        'email' => 'required|email|exists:users,email'
    ]);

    $user = $this->repo->findUserByEmail($request->email);

    if (!$user) {
        return response()->json([
            'message' => 'invalid email'
        ], 400);
    }
    if ($user->email_verified_at) {
        return response()->json([
            'message' => 'email already verified'
        ], 400);
    }
    $otp = $this->repo->getOtpByEmail($user->email);
    $expiresAt = $otp->expires_at;
    if ($expiresAt && now()->lt($expiresAt)) {
            $diffInMinutes = now()->diffInMinutes($expiresAt);
        return response()->json([
            'message' => 'OTP already sent. Please wait before requesting a new one. or try again after ' .(int) $diffInMinutes . ' minutes.'
        ], 429);
    }
    $otp = rand(100000, 999999);
    $token = Str::random(60);
   $this->repo->updateOtp($user->email, [
        'token' => $token,
        'otp' => Hash::make($otp),
        'expires_at' => now()->addMinutes(15)
    ]);
    Mail::to($user->email)->queue(new EmailVerification($otp));

    return response()->json([
        'token' => $token,
        'message' => 'sent otp for email verification'
    ]);
}
public function ResendOtpTeacher(Request $request)
{
    $request->validate([
        'email' => 'required|email|exists:teachers,email'
    ]);

    $user = $this->repo->findTeacherByEmail($request->email);

    if (!$user) {
        return response()->json([
            'message' => 'invalid email'
        ], 400);
    }
    if ($user->email_verified_at) {
        return response()->json([
            'message' => 'email already verified'
        ], 400);
    }
    $otp = $this->repo->getOtpByEmailTeacher($user->email);
    $expiresAt = $otp->expires_at;
    
   
    
    if ($expiresAt && now()->lt($expiresAt)) {
        $diffInMinutes = now()->diffInMinutes($expiresAt);
        return response()->json([
            'message' => 'OTP already sent. Please wait before requesting a new one. or try again after ' .(int) $diffInMinutes . ' minutes.'
        ], 429);
    }
    $otp = rand(100000, 999999);
    $token = Str::random(60);
   $this->repo->updateOtpTeacher($user->email, [
        'token' => $token,
        'otp' => Hash::make($otp),
        'expires_at' => now()->addMinutes(15)
    ]);
    Mail::to($user->email)->queue(new EmailVerification($otp));

    return response()->json([
        'token' => $token,
        'message' => 'sent otp for email verification'
    ]);

}
public function getTeacher(){
  return $this->repo->getTeacherWithNumberStudents();

}
public function updateTeacher($data){
    $teacher=Auth::guard('teacher')->user()->id ;
    $this->repo->updateTeacher($teacher, $data);

}   
public function LoginAdmin($request){
    $request->validate([
        'email' => 'required|email|exists:users,email',
        'password' => 'required|string',
        'fcm_token' => 'required|string',
    ]);

    $admin = $this->repo->findAdminByEmail($request->email);

    if (!$admin || !Hash::check($request->password, $admin->password)) {
        return response()->json([
            'message' => 'Invalid email or password'
        ], 400);
    }

    $token = $admin->createToken('admin_token')->plainTextToken;
    $admin->fcm_token = $request->fcm_token;
    $admin->save();

    return response()->json([
        'message' => 'Login successful',
        'token' => $token,
    ]);
}

}