<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class SpecialOrderRequest extends FormRequest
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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'celebrity_id' => 'required|exists:users,id',
            'services' => 'required|array',
            'services.*.service_id' => 'required|exists:services,id',
            'services.*.details' => 'required|string',
            'services.*.link' => 'required|url',
            'services.*.files' => 'nullable|array',
            'services.*.files.*' => 'file|mimes:jpg,jpeg,png,mp4|max:20480',
            'services.*.question' => 'nullable|string',
            'services.*.answers' => 'nullable|array',
            'services.*.answers.*' => 'nullable|string',
            'services.*.correct_answer_index' => 'nullable|integer',
            'payment_method'=>'required|string',

        ];
    }
}
