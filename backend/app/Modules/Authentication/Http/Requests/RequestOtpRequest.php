<?php

namespace App\Modules\Authentication\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RequestOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'regex:/^\+?[0-9]{8,15}$/'],
            'purpose' => ['sometimes', 'string', 'in:login,register,phone_change,pin_reset'],
            'device_id' => ['sometimes', 'string', 'max:100'],
        ];
    }
}
