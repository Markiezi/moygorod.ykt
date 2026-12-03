<?php

namespace Tests\Feature;

use App\Models\Proposal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProposalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_authors_can_save_edit_and_submit_only_their_own_drafts(): void
    {
        $author = User::factory()->create();
        $otherUser = User::factory()->create();
        $payload = $this->proposalPayload();

        $this->actingAs($author, 'sanctum')
            ->postJson('/api/proposals/drafts', $payload)
            ->assertCreated()
            ->assertJsonPath('data.status', 'draft');

        $proposal = Proposal::query()->firstOrFail();
        $this->getJson('/api/me/proposals')
            ->assertOk()
            ->assertJsonPath('data.0.id', $proposal->id);

        $this->actingAs($otherUser, 'sanctum')
            ->patchJson("/api/me/proposals/{$proposal->id}", $payload)
            ->assertForbidden();

        $this->actingAs($author, 'sanctum')
            ->patchJson("/api/me/proposals/{$proposal->id}", array_merge($payload, ['title' => 'Обновлённое предложение']))
            ->assertOk()
            ->assertJsonPath('data.title', 'Обновлённое предложение')
            ->assertJsonPath('data.status', 'draft');

        $this->postJson("/api/me/proposals/{$proposal->id}/submit")
            ->assertOk()
            ->assertJsonPath('data.status', 'pending');

        $this->patchJson("/api/me/proposals/{$proposal->id}", $payload)->assertConflict();
    }

    public function test_returned_proposal_can_be_edited_and_resubmitted_for_moderation(): void
    {
        $author = User::factory()->create();
        $proposal = $this->createProposal($author);
        $moderator = User::factory()->create();
        $moderator->forceFill(['role' => 'moderator'])->save();

        $this->actingAs($moderator, 'sanctum')
            ->patchJson("/api/moderation/proposals/{$proposal->id}/review", [
                'status' => 'revision_requested',
                'note' => 'Уточните место установки.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'revision_requested');

        $this->actingAs($author, 'sanctum')
            ->getJson('/api/me/proposals')
            ->assertOk()
            ->assertJsonPath('data.0.moderation_note', 'Уточните место установки.')
            ->assertJsonPath('data.0.status', 'revision_requested');

        $this->patchJson("/api/me/proposals/{$proposal->id}", array_merge(
            $this->proposalPayload(),
            ['place' => 'Площадь Победы'],
        ))
            ->assertOk()
            ->assertJsonPath('data.status', 'draft');

        $this->postJson("/api/me/proposals/{$proposal->id}/submit")
            ->assertOk()
            ->assertJsonPath('data.status', 'pending');
    }

    public function test_moderators_can_filter_queue_and_see_duplicate_proposals(): void
    {
        $author = User::factory()->create();
        $original = $this->createProposal($author);
        $duplicate = $this->createProposal($author, ['title' => '  '.$original->title.'  ']);
        $approved = $this->createProposal($author, [
            'title' => 'Одобренная идея',
            'status' => 'approved',
        ]);
        $moderator = User::factory()->create();
        $moderator->forceFill(['role' => 'moderator'])->save();

        $this->actingAs($moderator, 'sanctum')
            ->getJson('/api/moderation/proposals?status=pending')
            ->assertOk()
            ->assertJsonPath('data.1.possible_duplicate_id', $original->id);

        $this->getJson('/api/moderation/proposals?status=approved')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $approved->id);

        $this->getJson('/api/moderation/proposals?status=invalid')->assertUnprocessable();

        $this->assertDatabaseHas('proposals', ['id' => $duplicate->id, 'status' => 'pending']);
    }

    public function test_proposal_submissions_are_rate_limited_per_account(): void
    {
        $author = User::factory()->create();
        $payload = $this->proposalPayload();
        $this->actingAs($author, 'sanctum');

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/proposals', array_merge($payload, ['title' => 'Идея '.$attempt]))
                ->assertCreated();
        }

        $this->postJson('/api/proposals', $payload)->assertTooManyRequests();
        $this->assertDatabaseCount('proposals', 5);
    }

    private function createProposal(User $author, array $overrides = []): Proposal
    {
        return Proposal::query()->create(array_merge([
            'user_id' => $author->id,
            'title' => 'Освещение во дворе',
            'category' => 'lighting',
            'place' => 'Северный квартал',
            'body' => 'Добавить освещение у пешеходной дорожки.',
            'status' => 'pending',
        ], $overrides));
    }

    private function proposalPayload(): array
    {
        return [
            'title' => 'Безопасный переход',
            'category' => 'improvement',
            'place' => 'Площадь Победы',
            'body' => 'Добавить освещение у перехода.',
        ];
    }
}
