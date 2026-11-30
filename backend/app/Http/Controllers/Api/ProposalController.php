<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Proposal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProposalController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:160'],
        ]);

        $query = Proposal::query()->latest();

        if (! empty($data['q'])) {
            $term = '%'.$data['q'].'%';
            $query->where(function ($inner) use ($term) {
                $inner->where('title', 'ilike', $term)
                    ->orWhere('place', 'ilike', $term)
                    ->orWhere('body', 'ilike', $term);
            });
        }

        $items = $query->limit(5)->get(['id', 'title', 'category', 'place', 'created_at']);

        return response()->json(['data' => $items]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'category' => ['required', 'in:improvement,lighting,transport,care'],
            'place' => ['nullable', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:4000'],
            'photos' => ['nullable', 'array', 'max:4'],
            'photos.*' => ['image', 'max:4096'],
        ], [
            'title.required' => 'Укажите название инициативы.',
            'category.required' => 'Выберите категорию.',
            'category.in' => 'Выберите категорию из списка.',
            'body.required' => 'Опишите предложение.',
            'photos.max' => 'Можно прикрепить не больше 4 фотографий.',
            'photos.*.image' => 'Прикрепите файлы в формате изображения.',
        ]);

        $proposal = Proposal::create([
            'user_id' => $request->user()->id,
            'title' => $data['title'],
            'category' => $data['category'],
            'place' => $data['place'] ?? null,
            'body' => $data['body'],
        ]);

        foreach ($request->file('photos', []) as $photo) {
            $path = $photo->store('proposals', 'public');
            $proposal->photos()->create([
                'path' => Storage::disk('public')->url($path),
            ]);
        }

        return response()->json([
            'id' => $proposal->id,
            'title' => $proposal->title,
        ], 201);
    }
}
