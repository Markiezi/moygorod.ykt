<?php

namespace Tests\Feature;

use App\Services\LocalProposalClassifier;
use Illuminate\Support\Facades\Http;
use LogicException;
use Tests\TestCase;

class LocalProposalClassifierTest extends TestCase
{
    public function test_classifier_stub_does_not_make_an_external_request(): void
    {
        Http::fake();
        config(['ai.model' => null]);

        $result = app(LocalProposalClassifier::class)->classify('Освещение', 'Добавить фонари во дворе.');

        $this->assertSame(['status' => 'stub', 'category' => null], $result);
        Http::assertNothingSent();
    }

    public function test_classifier_rejects_non_local_endpoints(): void
    {
        config([
            'ai.model' => 'local-model',
            'ai.local_url' => 'https://remote.example',
        ]);

        $this->expectException(LogicException::class);

        app(LocalProposalClassifier::class)->classify('Освещение', 'Добавить фонари во дворе.');
    }
}
