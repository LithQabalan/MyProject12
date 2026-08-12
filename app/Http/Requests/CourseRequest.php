<?php

namespace App\Http\Requests;


use Illuminate\Foundation\Http\FormRequest;

class CourseRequest extends FormRequest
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
            'title' => 'required|string',
            'description' => 'required|string',
            'price' => 'required|numeric',
            'image' => 'nullable|image|max:2048' ,
             'duration' => 'nullable|integer|min:0',
             'level' => 'nullable|string|max:255',
                'discount' => 'nullable|numeric|min:0|max:100',
                  'section_id' => [
            'nullable',
            'exists:sections,id',
            'required_without:new_section_name',
            'prohibited_unless:new_section_name,null',
        ],

        // مطلوب إذا لم يوجد section_id
        'new_section_name' => [
            'nullable',
            'string',
            'max:255',
            'required_without:section_id',
            'prohibited_unless:section_id,null',
        ],
        ];
    }
}
