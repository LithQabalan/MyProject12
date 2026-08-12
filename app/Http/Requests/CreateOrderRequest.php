<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateOrderRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
             'course_id' => 'required|exists:courses,id',
            'type_of_payment' => 'required|in:syriatelCash,shamCash,Haram',
            'number_of_messages_payment' => 'required|unique:orders,number_of_messages_payment|min:1' ,
            'image_path' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ];

    }
    public function messages(): array
    {
        return [
            'course_id.required' => 'Course ID is required.',
            'course_id.exists' => 'The selected course does not exist.',
            'type_of_payment.required' => 'Type of payment is required.',
            'type_of_payment.in' => 'Type of payment must be either syriatelCash, shamCash, or Haram.',
            'number_of_messages_payment.required' => 'Number of messages payment is required.',
            'number_of_messages_payment.unique' => 'You have already made a pending order with this number of messages.',
            'number_of_messages_payment.min' => 'Number of messages payment must be at least 1.',
            'image_path.required' => 'Image is required.',
        ];
    }
}
