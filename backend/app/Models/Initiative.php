<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Initiative extends Model
{
    protected $fillable = [
        'slug', 'title_ru', 'title_sah', 'summary_ru', 'summary_sah', 'image',
        'status', 'featured', 'support_count', 'against_count', 'abstain_count', 'closed_on',
    ];

    protected function casts(): array
    {
        return [
            'featured' => 'boolean',
            'closed_on' => 'date',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function ballots(): HasMany
    {
        return $this->hasMany(Ballot::class);
    }

    public function present(?string $choice = null): array
    {
        $total = $this->support_count + $this->against_count + $this->abstain_count;

        $percent = function (int $count) use ($total): int {
            if ($total === 0) {
                return 0;
            }

            return (int) round($count * 100 / $total);
        };

        return [
            'slug' => $this->slug,
            'title' => ['ru' => $this->title_ru, 'sah' => $this->title_sah],
            'summary' => ['ru' => $this->summary_ru, 'sah' => $this->summary_sah],
            'image' => $this->image,
            'status' => $this->status,
            'featured' => $this->featured,
            'closed_on' => $this->closed_on?->toDateString(),
            'support' => $percent($this->support_count),
            'against' => $percent($this->against_count),
            'abstain' => $percent($this->abstain_count),
            'total' => $total,
            'my_choice' => $choice,
        ];
    }
};
