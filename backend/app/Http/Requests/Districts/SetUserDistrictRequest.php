<?php

namespace App\Http\Requests\Districts;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SetUserDistrictRequest extends FormRequest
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
