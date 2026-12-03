<?php

namespace App\Http\Requests\Moderation;

use Illuminate\Foundation\Http\FormRequest;

class ReviewSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'in:approved,rejected,revision_requested'],
            'note' => ['required_if:status,revision_requested', 'nullable', 'string', 'max:2000'],
        ];
    }
}
