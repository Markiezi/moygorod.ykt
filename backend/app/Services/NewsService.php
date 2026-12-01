<?php

namespace App\Services;

use App\DTO\News\NewsFilterDto;
use App\Models\NewsArticle;

class NewsService
{
    public function index(NewsFilterDto $filters): array
    {
        $query = NewsArticle::query();

        if (! empty($filters->topic)) {
            $query->where('topic', $filters->topic);
        }

        if (! empty($filters->query)) {
            $term = '%'.$filters->query.'%';
            $query->where(function ($inner) use ($term) {
                $inner->where('title_ru', 'ilike', $term)
                    ->orWhere('title_sah', 'ilike', $term)
                    ->orWhere('excerpt_ru', 'ilike', $term)
                    ->orWhere('excerpt_sah', 'ilike', $term);
            });
        }

        $query->orderBy('published_on', $filters->sort === 'oldest' ? 'asc' : 'desc');

        return $query->get()
            ->map(fn (NewsArticle $article) => $article->present())
            ->all();
    }

    public function show(NewsArticle $article): array
    {
        return $article->present();
    }
}
