<?php

namespace App\Services;

use App\DTO\Initiatives\InitiativeFilterDto;
use App\DTO\Initiatives\VoteInitiativeDto;
use App\Models\Ballot;
use App\Models\Initiative;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class InitiativeService
{
    public function index(?int $userId, InitiativeFilterDto $filters): array
    {
        $choices = $this->choicesFor($userId);
        $query = Initiative::query()
            ->orderByDesc('featured')
            ->orderByDesc('closed_on')
            ->orderBy('id');

        if ($filters->districtId !== null) {
            $query->where(function ($query) use ($filters) {
                $query->whereNull('district_id')->orWhere('district_id', $filters->districtId);
            });
        }

        $initiatives = $query->get();
        $districtCounts = $filters->districtId === null
            ? []
            : $this->countsForDistrict($filters->districtId, $initiatives->modelKeys());

        return $initiatives
            ->map(fn (Initiative $item) => $item->present(
                $choices[$item->id] ?? null,
                $districtCounts[$item->id] ?? null,
            ))
            ->all();
    }

    public function show(Initiative $initiative, ?int $userId, InitiativeFilterDto $filters): array
    {
        $choice = $userId
            ? Ballot::query()
                ->where('user_id', $userId)
                ->where('initiative_id', $initiative->id)
                ->value('choice')
            : null;

        $districtId = $filters->districtId;
        $counts = $districtId === null
            ? null
            : ($this->countsForDistrict($districtId, [$initiative->id])[$initiative->id] ?? []);

        return $initiative->present($choice, $counts);
    }

    public function vote(Initiative $initiative, User $user, VoteInitiativeDto $data): ?array
    {
        $choice = $data->choice;
        $user->refresh();
        $user->loadMissing('district');

        if (! $user->residency_verified_at || ! $user->district_id || ! $user->district?->is_active) {
            throw new AuthorizationException('Требуется подтверждение проживания в выбранном округе.');
        }

        $accepted = DB::transaction(function () use ($initiative, $user, $choice) {
            $initiative = Initiative::query()
                ->whereKey($initiative->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $initiative->status !== 'active'
                || ($initiative->closed_on && $initiative->closed_on->endOfDay()->isPast())
            ) {
                return false;
            }

            if ($initiative->district_id !== null && $initiative->district_id !== $user->district_id) {
                throw new AuthorizationException('Голосование доступно только жителям округа инициативы.');
            }

            $ballot = Ballot::query()
                ->where('user_id', $user->id)
                ->where('initiative_id', $initiative->id)
                ->lockForUpdate()
                ->first();

            $column = $choice.'_count';

            if ($ballot) {
                if ($ballot->district_id !== $user->district_id) {
                    throw new AuthorizationException('Для смены округа требуется повторная проверка проживания.');
                }

                if ($ballot->choice === $choice) {
                    return true;
                }

                $previous = $ballot->choice.'_count';
                $initiative->decrement($previous);
                $ballot->update(['choice' => $choice]);
            } else {
                Ballot::create([
                    'user_id' => $user->id,
                    'initiative_id' => $initiative->id,
                    'district_id' => $user->district_id,
                    'choice' => $choice,
                ]);
            }

            $initiative->increment($column);

            return true;
        });

        if (! $accepted) {
            return null;
        }

        return $initiative->refresh()->present(
            $choice,
            $this->countsForDistrict($user->district_id, [$initiative->id])[$initiative->id] ?? [],
        );
    }

    private function choicesFor(?int $userId): array
    {
        if (! $userId) {
            return [];
        }

        return Ballot::query()
            ->where('user_id', $userId)
            ->pluck('choice', 'initiative_id')
            ->all();
    }

    private function countsForDistrict(int $districtId, array $initiativeIds): array
    {
        if ($initiativeIds === []) {
            return [];
        }

        $counts = array_fill_keys($initiativeIds, [
            'support' => 0,
            'against' => 0,
            'abstain' => 0,
        ]);

        $ballots = Ballot::query()
            ->where('district_id', $districtId)
            ->whereIn('initiative_id', $initiativeIds)
            ->selectRaw('initiative_id, choice, COUNT(*) as count')
            ->groupBy('initiative_id', 'choice')
            ->get();

        foreach ($ballots as $ballot) {
            $counts[$ballot->initiative_id][$ballot->choice] = (int) $ballot->count;
        }

        return $counts;
    }
}
