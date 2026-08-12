<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChangePassword;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\RegisterTeacher;

use App\Http\Requests\VerifyOtpRequest;

use App\Services\AuthService;
use Illuminate\Http\Request;


class AuthController extends Controller
{
    protected AuthService $service;

    public function __construct(AuthService $service)
    {
        $this->service = $service;
    }

    public function register(RegisterRequest $request)
    {
        return $this->service->register($request);
    }
    public function verifyOtp(VerifyOtpRequest $request)
    {
        return $this->service->verifyOtp($request);
    }
    public function login(LoginRequest $request)
    {
        return $this->service->login($request);
    }
    public function logout(Request $request)
    {
        return $this->service->logout($request);
    }
    public function ResetPassword(Request $request)
    {
        return $this->service->ResetPassword($request);
    }
    public function changePassword(ChangePassword $request)
    {
        return $this->service->changePassword($request);
    }
    public function registerTeacher(RegisterTeacher $request)
    {
        return $this->service->registerTeacher($request);
    }
    public function verifyOtpTeacher(VerifyOtpRequest $request)
    {
        return $this->service->verifyOtpTeacher($request);
    }
    public function loginTeacher(LoginRequest $request)
    {
        return $this->service->loginTeacher($request);
    }
    public function logoutTeacher(Request $request)
    {
        return $this->service->logoutTeacher($request);
    }
    public function ResetPasswordTeacher(Request $request)
    {
        return $this->service->ResetPasswordTeacher($request);
    }
    public function changePasswordTeacher(ChangePassword $request)
    {
        return $this->service->changePasswordTeacher($request);
    }
    public function deleteAccount(Request $request)
    {
        return $this->service->deleteAccount($request);
    }
    public function deleteTeacherAccount(Request $request)
    {
        return $this->service->deleteTeacherAccount($request);
    }
    public function ResendOtpUser(Request $request)
    {
        return $this->service->ResendOtpUser($request);
    }
    public function ResendOtpTeacher(Request $request)
    {
        return $this->service->ResendOtpTeacher($request);
    }

    public function getTeacher()
    {
        return $this->service->getTeacher();
    }
    public function LoginAdmin(Request $request)
{
    return $this->service->LoginAdmin($request);
}

}
