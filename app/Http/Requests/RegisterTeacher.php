<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password; // ضروري جداً

class RegisterTeacher extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'First_name' => ['required', 'string', 'max:255'],
            'Last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:teachers'], // تأكد أن الجدول اسمه teachers
            'password' => [
                'required', 
                'string', 
                Password::min(8)
                    ->letters()
                    ->mixedCase()
                    ->numbers()
                    ->symbols()
            ],
            'device_id' => ['required'],
        ];
    }

    public function messages(): array
    {
        return [
            'First_name.required' => 'First name is required.',
            'Last_name.required' => 'Last name is required.',
            'email.required' => 'Email is required.',
            'email.email' => 'Email must be a valid email address.',
            'email.unique' => 'This email is already registered.',
            'password.required' => 'Password is required.',
            'device_id.required' => 'Device ID is required.',
            
            // بما أننا دمجنا قواعد كلمة المرور، يمكنك تخصيص رسالة عامة للخطأ هكذا:
            'password' => 'The password must be at least 8 characters and include letters, mixed case, numbers, and symbols.',
        ];
    }
}