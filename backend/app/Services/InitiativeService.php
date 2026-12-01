<?php

namespace App\Services;

use App\DTO\Initiatives\VoteInitiativeDto;
use App\Models\Ballot;
use App\Models\Initiative;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class InitiativeService
{
    public function index(?int $userId): array
    {
        $choices = $this->choicesFor($userId);

        return Initiative::query()
            ->orderByDesc('featured')
            ->orderByDesc('closed_on')
            ->orderBy('id')
            ->get()
            ->map(fn (Initiative $item) => $item->present($choices[$item->id] ?? null))
            ->all();
    }

    public function show(Initiative $initiative, ?int $userId): array
    {
        $choice = $userId
            ? Ballot::query()
                ->where('user_id', $userId)
                ->where('initiative_id', $initiative->id)
                ->value('choice')
            : null;

        return $initiative->present($choice);
    }

    public function vote(Initiative $initiative, User $user, VoteInitiativeDto $data): ?array
    {
        if ($initiative->status !== 'active') {
            return null;
        }

        $choice = $data->choice;

        DB::transaction(function () use ($initiative, $user, $choice) {
            $ballot = Ballot::query()
                ->where('user_id', $user->id)
                ->where('initiative_id', $initiative->id)
                ->lockForUpdate()
                ->first();

            $column = $choice.'_count';

            if ($ballot) {
                if ($ballot->choice === $choice) {
                    return;
                }

                $previous = $ballot->choice.'_count';
                $initiative->decrement($previous);
                $ballot->update(['choice' => $choice]);
            } else {
                Ballot::create([
                    'user_id' => $user->id,
                    'initiative_id' => $initiative->id,
                    'choice' => $choice,
                ]);
            }

            $initiative->increment($column);
        });

        return $initiative->refresh()->present($choice);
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
}
