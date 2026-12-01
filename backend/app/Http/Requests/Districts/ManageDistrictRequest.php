<?php

namespace App\Http\Requests\Districts;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ManageDistrictRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $district = $this->route('district');

        return [
            'slug' => ['required', 'string', 'max:100', Rule::unique('districts', 'slug')->ignore($district?->id)],
            'name_ru' => ['required', 'string', 'max:120'],
            'name_sah' => ['required', 'string', 'max:120'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
