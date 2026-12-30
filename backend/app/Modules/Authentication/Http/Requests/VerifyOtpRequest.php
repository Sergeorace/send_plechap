<?php

namespace App\Modules\Authentication\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VerifyOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'regex:/^\+?[0-9]{8,15}$/'],
            'code' => ['required', 'string', 'size:'.config('plechap.otp.length', 6)],
            'purpose' => ['sometimes', 'string', 'in:login,register,phone_change,pin_reset'],
            'name' => ['sometimes', 'string', 'max:120'],
            'email' => ['sometimes', 'nullable', 'email', 'max:190'],
            'device_id' => ['sometimes', 'string', 'max:100'],
            'platform' => ['sometimes', 'string', 'in:android,ios,web'],
            'fcm_token' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }
}
