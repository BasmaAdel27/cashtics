<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class TaskRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }


    public function rules(): array
    {
        return [
            'social_id' => 'required|integer',
            'country_id' => 'required|integer',
            'service_name_id' => 'required|integer',
            'task_details'=>'required|string',
            'task_link'=>'required|string|url',
            'ageRange_id'=>'required|integer',
            'total_number'=>'required|integer',
            'total_amount'=>'required|numeric|min:1',
            'payment_method'=>'required|string',
        ];
    }
}
