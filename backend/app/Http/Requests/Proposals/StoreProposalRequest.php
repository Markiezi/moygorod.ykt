<?php

namespace App\Http\Requests\Proposals;

use Illuminate\Foundation\Http\FormRequest;

class StoreProposalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'category' => ['required', 'in:improvement,lighting,transport,care'],
            'place' => ['nullable', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:4000'],
            'photos' => ['nullable', 'array', 'max:4'],
            'photos.*' => ['image', 'max:4096'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Укажите название инициативы.',
            'category.required' => 'Выберите категорию.',
            'category.in' => 'Выберите категорию из списка.',
            'body.required' => 'Опишите предложение.',
            'photos.max' => 'Можно прикрепить не больше 4 фотографий.',
            'photos.*.image' => 'Прикрепите файлы в формате изображения.',
        ];
    }
}
