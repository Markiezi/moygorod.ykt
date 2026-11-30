<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NewsArticle extends Model
{
    protected $fillable = [
        'slug', 'topic', 'title_ru', 'title_sah', 'excerpt_ru', 'excerpt_sah',
        'body_ru', 'body_sah', 'image', 'published_on',
    ];

    protected function casts(): array
    {
        return [
            'published_on' => 'date',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function present(): array
    {
        return [
            'slug' => $this->slug,
            'topic' => $this->topic,
            'title' => ['ru' => $this->title_ru, 'sah' => $this->title_sah],
            'excerpt' => ['ru' => $this->excerpt_ru, 'sah' => $this->excerpt_sah],
            'body' => ['ru' => $this->body_ru, 'sah' => $this->body_sah],
            'image' => $this->image,
            'published_on' => $this->published_on->toDateString(),
        ];
    }
}
