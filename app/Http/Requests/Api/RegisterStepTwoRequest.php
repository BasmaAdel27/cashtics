<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class RegisterStepTwoRequest extends FormRequest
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
            'user_id' => 'required|exists:users,id',
            'gender' => 'required',
            'birth_of_date' => 'required|date',
            'country_id' => 'required|integer',
            'city_id' => 'required|integer',
            'password' => [
                'required',
                'string',
                'min:8',
                'regex:/[A-Z]/',
                'regex:/[a-z]/',
                'regex:/[0-9]/',
                'regex:/[~!@#$%^&*()_+]/',
            ],
            'password_confirmation' => 'required|same:password',
            'social_links' => 'nullable|array',
            'social_links.*.social_link' => 'nullable|url',
            'social_links.*.followers_numbers' => 'nullable|integer|min:0',
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $userId = $this->user_id;

            $socialLinks = $this->social_links;
            $atLeastOneLinkProvided = false;
            foreach ($socialLinks as $social => $data) {

                if (!empty($data['social_link'])) {
                    $atLeastOneLinkProvided = true;
                    break;
                }
            }
            if (!$atLeastOneLinkProvided) {
                $validator->errors()->add('social_links', trans('api.At_least_one_social_media_link_must_be_provided.'));
            }

            foreach ($socialLinks as $social => $data) {
                $link = $data['social_link'] ?? null;
                $followers = $data['followers_numbers'] ?? null;

                if (!empty($link) && empty($followers)) {
                    $validator->errors()->add($social . '.followers_numbers', trans('api.'.$social.'_link_requires_followers_number'));
                }

                if (empty($link) && !empty($followers)) {
                    $validator->errors()->add($social . '.social_link', trans('api.'.$social.'_followers_number_requires_link'));
                }
            }
        });
    }


}
