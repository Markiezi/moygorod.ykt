<?php

namespace App\Http\Requests\Fundraising;

use Illuminate\Foundation\Http\FormRequest;

class CreateDemoDonationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'integer', 'min:100', 'max:100000'],
        ];
    }
}
