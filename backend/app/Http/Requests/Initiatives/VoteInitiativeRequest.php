<?php

namespace App\Http\Requests\Initiatives;

use Illuminate\Foundation\Http\FormRequest;

class VoteInitiativeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'choice' => ['required', 'in:support,against,abstain'],
        ];
    }

    public function messages(): array
    {
        return [
            'choice.required' => 'Выберите вариант.',
            'choice.in' => 'Неизвестный вариант голосования.',
        ];
    }
}
