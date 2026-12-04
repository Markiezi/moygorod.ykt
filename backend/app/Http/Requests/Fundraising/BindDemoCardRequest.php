<?php

namespace App\Http\Requests\Fundraising;

use Illuminate\Foundation\Http\FormRequest;

class BindDemoCardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'brand' => ['required', 'string', 'in:mir,visa,mastercard'],
            'last_four' => ['required', 'string', 'regex:/^\d{4}$/'],
            'card_number' => ['prohibited'],
            'cvv' => ['prohibited'],
        ];
    }
}
