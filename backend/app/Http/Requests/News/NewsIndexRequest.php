<?php

namespace App\Http\Requests\News;

use Illuminate\Foundation\Http\FormRequest;

class NewsIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:120'],
            'topic' => ['nullable', 'in:improvement,voting,people'],
            'sort' => ['nullable', 'in:newest,oldest'],
        ];
    }
}
