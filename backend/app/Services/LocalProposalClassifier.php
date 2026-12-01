<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use JsonException;
use LogicException;

class LocalProposalClassifier
{
    private const CATEGORIES = ['improvement', 'lighting', 'transport', 'care'];

    /**
     * @return array{status: string, category: ?string}
     */
    public function classify(string $title, string $body): array
    {
        $model = config('ai.model');

        if (! $model) {
            return ['status' => 'stub', 'category' => null];
        }

        $url = rtrim((string) config('ai.local_url'), '/');
        $parts = parse_url($url);

        if (
            ! is_array($parts)
            || ($parts['scheme'] ?? null) !== 'http'
            || ! in_array(strtolower($parts['host'] ?? ''), ['127.0.0.1', 'localhost', '::1', '[::1]'], true)
        ) {
            throw new LogicException('Локальная модель должна быть доступна только по HTTP через loopback.');
        }

        $prompt = 'Classify the civic proposal into exactly one category: improvement, lighting, transport, or care. '
            .'Return only JSON: {"category":"..."}. Title: '.$title.' Proposal: '.$body;

        try {
            $response = Http::timeout(8)->post($url.'/api/generate', [
                'model' => $model,
                'prompt' => $prompt,
                'format' => 'json',
                'stream' => false,
            ])->throw();
        } catch (ConnectionException|RequestException $exception) {
            Log::warning('Local proposal classifier is unavailable.', [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return ['status' => 'unavailable', 'category' => null];
        }

        $result = $response->json('response');

        if (! is_string($result)) {
            Log::warning('Local proposal classifier returned an invalid response shape.');

            return ['status' => 'invalid_response', 'category' => null];
        }

        try {
            $classification = json_decode($result, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            Log::warning('Local proposal classifier returned invalid JSON.', [
                'exception' => $exception::class,
            ]);

            return ['status' => 'invalid_response', 'category' => null];
        }

        if (! is_array($classification)) {
            Log::warning('Local proposal classifier returned a non-object JSON value.');

            return ['status' => 'invalid_response', 'category' => null];
        }

        $category = $classification['category'] ?? null;

        if (! is_string($category) || ! in_array($category, self::CATEGORIES, true)) {
            Log::warning('Local proposal classifier returned an unknown category.');

            return ['status' => 'invalid_response', 'category' => null];
        }

        return ['status' => 'available', 'category' => $category];
    }
}
