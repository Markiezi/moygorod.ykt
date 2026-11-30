<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ballot;
use App\Models\Initiative;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InitiativeController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user('sanctum')?->id;
        $choices = $this->choicesFor($userId);

        $items = Initiative::query()
            ->orderByDesc('featured')
            ->orderByDesc('closed_on')
            ->orderBy('id')
            ->get()
            ->map(fn (Initiative $item) => $item->present($choices[$item->id] ?? null));

        return response()->json(['data' => $items]);
    }

    public function show(Request $request, Initiative $initiative)
    {
        $userId = $request->user('sanctum')?->id;
        $choice = $userId
            ? Ballot::query()->where('user_id', $userId)->where('initiative_id', $initiative->id)->value('choice')
            : null;

        return response()->json($initiative->present($choice));
    }

    public function vote(Request $request, Initiative $initiative)
    {
        $data = $request->validate([
            'choice' => ['required', 'in:support,against,abstain'],
        ], [
            'choice.required' => 'Выберите вариант.',
            'choice.in' => 'Неизвестный вариант голосования.',
        ]);

        if ($initiative->status !== 'active') {
            return response()->json([
                'message' => 'Голосование по этой инициативе уже завершено.',
            ], 422);
        }

        $user = $request->user();

        DB::transaction(function () use ($initiative, $user, $data) {
            $ballot = Ballot::query()
                ->where('user_id', $user->id)
                ->where('initiative_id', $initiative->id)
                ->lockForUpdate()
                ->first();

            $column = $data['choice'].'_count';

            if ($ballot) {
                if ($ballot->choice === $data['choice']) {
                    return;
                }

                $previous = $ballot->choice.'_count';
                $initiative->decrement($previous);
                $ballot->update(['choice' => $data['choice']]);
            } else {
                Ballot::create([
                    'user_id' => $user->id,
                    'initiative_id' => $initiative->id,
                    'choice' => $data['choice'],
                ]);
            }

            $initiative->increment($column);
        });

        $initiative->refresh();

        return response()->json($initiative->present($data['choice']));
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
