<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class WithdrawRequest extends FormRequest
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
        $rules = [
            'pay_method' => 'required|string',
            'amount' => 'required|numeric|min:0.01',
        ];

        if ($this->pay_method == 'Western_Union') {
            $rules['country_id'] = 'required';
            $rules['id_number'] = 'required|min:2';
            $rules['name'] = 'required|string';
        }

        if ($this->pay_method == 'SpaceRemit Wallet') {
            $rules['spaceremit_email'] = 'required|email:rfc,dns';
        }

        if ($this->pay_method == 'Paypal') {
            $rules['paypal_email'] = 'required|email:rfc,dns';
        }

        if ($this->pay_method == 'Binance USDT') {
            $rules['network_address'] = 'required';
            $rules['currency_type'] = 'required';
            $rules['wallet_address'] = 'required';
        }

        return $rules;
    }
}
