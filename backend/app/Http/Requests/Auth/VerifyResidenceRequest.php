<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class VerifyResidenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['reference' => ['required', 'string', 'max:255']];
    }

    public function messages(): array
    {
        return ['reference.required' => 'Укажите код подтверждения проживания.'];
    }
}
