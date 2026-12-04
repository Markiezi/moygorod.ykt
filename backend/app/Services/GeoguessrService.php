<?php

namespace App\Services;

use App\Models\CurrencyTransaction;
use App\Models\GeoguessrRound;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GeoguessrService
{
    private const LOCATIONS = [
        [
            'slug' => 'lena-pillars',
            'scene' => 'pillars',
            'coordinates' => [61.1077, 128.6617],
            'clue' => [
                'ru' => 'Каменные великаны выстроились вдоль берега большой сибирской реки.',
                'sah' => 'Улахан өрүстээҕи өтөххө чулуу улахан тирэхтэр тураллар.',
            ],
            'name' => ['ru' => 'Ленские столбы', 'sah' => 'Өлүөнэ өтөхтэрэ'],
        ],
        [
            'slug' => 'yakutsk-center',
            'scene' => 'city',
            'coordinates' => [62.0278, 129.7042],
            'clue' => [
                'ru' => 'Мы в столице республики, на площади у старинной башни-символа города.',
                'sah' => 'Республика сүрүн куоратыгар, куорат бэлиэтин кэргэнин аттыгарбыт.',
            ],
            'name' => ['ru' => 'Старый город Якутска', 'sah' => 'Дьокуускай куората'],
        ],
        [
            'slug' => 'bulus-glacier',
            'scene' => 'ice',
            'coordinates' => [61.2760, 127.1440],
            'clue' => [
                'ru' => 'Ледяной родник здесь не тает даже в разгар короткого северного лета.',
                'sah' => 'Кыра сылгыны көрдөрөр кыһыннаах сир, сайын кэмигэр да мөҥү кэбиспэт.',
            ],
            'name' => ['ru' => 'Ледник Булуус', 'sah' => 'Булууһу мөҥү'],
        ],
        [
            'slug' => 'labynkyr-lake',
            'scene' => 'lake',
            'coordinates' => [62.5170, 143.6330],
            'clue' => [
                'ru' => 'Таинственное высокогорное озеро на востоке республики окружено легендами.',
                'sah' => 'Республика илиҥҥи өттүгэр уулусса ойуурга бөҕөҕөрбүт көлүөнэ.',
            ],
            'name' => ['ru' => 'Озеро Лабынкыр', 'sah' => 'Лабыҥкыр күөлэ'],
        ],
        [
            'slug' => 'verkhoyansk',
            'scene' => 'mountains',
            'coordinates' => [67.5506, 133.3900],
            'clue' => [
                'ru' => 'Небольшой город среди гор известен экстремально низкими зимними температурами.',
                'sah' => 'Таас хайалар икки ардыгар турар куорат кыһын тымныыта бэлиэтэ.',
            ],
            'name' => ['ru' => 'Верхоянск', 'sah' => 'Үөһээ Дьааҥы'],
        ],
        [
            'slug' => 'olyokminsk',
            'scene' => 'river',
            'coordinates' => [60.3743, 120.4200],
            'clue' => [
                'ru' => 'Старый город стоит у слияния двух рек к юго-западу от Якутска.',
                'sah' => 'Дьокуускайтан илиҥҥи өттүгэр икки өрүс холбоһор сиригэр уһун историялаах куорат.',
            ],
            'name' => ['ru' => 'Олёкминск', 'sah' => 'Өлүөхүмэ'],
        ],
    ];

    public function startRound(User $user): array
    {
        $location = self::LOCATIONS[array_rand(self::LOCATIONS)];
        $round = GeoguessrRound::query()->create([
            'id' => (string) Str::uuid(),
            'user_id' => $user->id,
            'location_slug' => $location['slug'],
        ]);

        return [
            'round_id' => $round->id,
            'scene' => $location['scene'],
            'clue' => $location['clue'],
            'map_bounds' => ['south' => 55, 'north' => 73, 'west' => 105, 'east' => 160],
        ];
    }

    public function submitGuess(User $user, string $roundId, float $latitude, float $longitude): array
    {
        return DB::transaction(function () use ($user, $roundId, $latitude, $longitude): array {
            $round = GeoguessrRound::query()
                ->where('user_id', $user->id)
                ->whereKey($roundId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($round->completed_at !== null) {
                return $this->result($round, $user->fresh());
            }

            $location = collect(self::LOCATIONS)->firstWhere('slug', $round->location_slug);
            if ($location === null) {
                throw new \LogicException('The saved GeoGuessr location is not configured.');
            }

            [$targetLatitude, $targetLongitude] = $location['coordinates'];
            $distance = $this->distanceMeters($latitude, $longitude, $targetLatitude, $targetLongitude);
            $score = (int) round(5000 * exp(-$distance / 2000));
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $earnedToday = CurrencyTransaction::query()
                ->where('user_id', $user->id)
                ->where('source', 'geoguessr')
                ->whereDate('created_at', now()->toDateString())
                ->exists();
            $diamonds = $earnedToday ? 0 : max(1, intdiv($score, 500));

            $round->forceFill([
                'guess_latitude' => $latitude,
                'guess_longitude' => $longitude,
                'distance_meters' => $distance,
                'score' => $score,
                'diamonds_earned' => $diamonds,
                'completed_at' => now(),
            ])->save();

            if ($diamonds > 0) {
                $lockedUser->increment('diamonds', $diamonds);
                CurrencyTransaction::query()->create([
                    'user_id' => $user->id,
                    'source' => 'geoguessr',
                    'event_id' => 'geoguessr-round:'.$round->id,
                    'amount' => $diamonds,
                ]);
            }

            return $this->result($round, $lockedUser->fresh(), $location);
        });
    }

    private function result(GeoguessrRound $round, User $user, ?array $location = null): array
    {
        $location ??= collect(self::LOCATIONS)->firstWhere('slug', $round->location_slug);
        if ($location === null) {
            throw new \LogicException('The saved GeoGuessr location is not configured.');
        }

        return [
            'location' => $location['name'],
            'coordinates' => [$location['coordinates'][1], $location['coordinates'][0]],
            'distance_meters' => $round->distance_meters,
            'score' => $round->score,
            'diamonds_earned' => $round->diamonds_earned,
            'diamonds' => $user->diamonds,
        ];
    }

    private function distanceMeters(float $latitude, float $longitude, float $targetLatitude, float $targetLongitude): int
    {
        $earthRadius = 6371000;
        $latDifference = deg2rad($targetLatitude - $latitude);
        $lonDifference = deg2rad($targetLongitude - $longitude);
        $a = sin($latDifference / 2) ** 2
            + cos(deg2rad($latitude)) * cos(deg2rad($targetLatitude)) * sin($lonDifference / 2) ** 2;

        return (int) round($earthRadius * 2 * asin(min(1, sqrt($a))));
    }
}
