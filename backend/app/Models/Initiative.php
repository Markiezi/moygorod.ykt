<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Initiative extends Model
{
    protected $fillable = [
        'slug', 'title_ru', 'title_sah', 'summary_ru', 'summary_sah', 'image',
        'status', 'featured', 'support_count', 'against_count', 'abstain_count', 'closed_on', 'district_id',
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

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function present(?string $choice = null, ?array $counts = null): array
    {
        $supportCount = $counts['support'] ?? $this->support_count;
        $againstCount = $counts['against'] ?? $this->against_count;
        $abstainCount = $counts['abstain'] ?? $this->abstain_count;
        $total = $supportCount + $againstCount + $abstainCount;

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
            'support' => $percent($supportCount),
            'against' => $percent($againstCount),
            'abstain' => $percent($abstainCount),
            'total' => $total,
            'my_choice' => $choice,
        ];
    }
}
