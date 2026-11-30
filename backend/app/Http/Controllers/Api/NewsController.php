<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NewsArticle;
use Illuminate\Http\Request;

class NewsController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'topic' => ['nullable', 'in:improvement,voting,people'],
            'sort' => ['nullable', 'in:newest,oldest'],
        ]);

        $query = NewsArticle::query();

        if (! empty($data['topic'])) {
            $query->where('topic', $data['topic']);
        }

        if (! empty($data['q'])) {
            $term = '%'.$data['q'].'%';
            $query->where(function ($inner) use ($term) {
                $inner->where('title_ru', 'ilike', $term)
                    ->orWhere('title_sah', 'ilike', $term)
                    ->orWhere('excerpt_ru', 'ilike', $term)
                    ->orWhere('excerpt_sah', 'ilike', $term);
            });
        }

        $sort = $data['sort'] ?? 'newest';
        $query->orderBy('published_on', $sort === 'oldest' ? 'asc' : 'desc');

        return response()->json([
            'data' => $query->get()->map(fn (NewsArticle $article) => $article->present()),
        ]);
    }

    public function show(NewsArticle $article)
    {
        return response()->json($article->present());
    }
}
