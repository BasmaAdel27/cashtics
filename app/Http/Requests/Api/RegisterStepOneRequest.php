<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class RegisterStepOneRequest extends FormRequest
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
            'f_name'     => 'required|string|min:2',
            'l_name'     => 'required|string|min:2',
            'username'   => 'required|string|unique:users',
            'email'      => 'required|email|unique:users',
            'phone'      => 'required|numeric|unique:users'
        ];
    }
}
