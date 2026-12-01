<?php

namespace App\Http\Requests\Initiatives;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InitiativeFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'district_id' => [
                'nullable',
                'integer',
                Rule::exists('districts', 'id')->where('is_active', true),
            ],
        ];
    }
}
