<?php

namespace App\Services\Asha;

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Google Gemini through the Interactions API. On the free tier Google may use
 * what is sent to improve its products, so keep it to test data.
 */
class GeminiProvider implements AiProvider
{
    public const URL = 'https://generativelanguage.googleapis.com/v1beta/interactions';

    public function configured(): bool
    {
        return filled(config('services.gemini.key'));
    }

    public function reply(string $instructions, string $conversation, array $schema): array
    {
        // The free tier is often busy: if the chosen model fails, try the
        // newest Flash-Lite once before giving up.
        $models = array_values(array_unique([config('services.gemini.model'), 'gemini-flash-lite-latest']));

        foreach ($models as $i => $model) {
            try {
                $response = Http::withHeaders([
                    'x-goog-api-key' => config('services.gemini.key'),
                    'Api-Revision' => '2026-05-20',
                ])->timeout(40)->acceptJson()->post(self::URL, [
                    'model' => $model,
                    'system_instruction' => $instructions,
                    'input' => $conversation,
                    'response_format' => ['type' => 'text', 'mime_type' => 'application/json', 'schema' => $schema],
                    'store' => false,
                ])->throw();

                break;
            } catch (RequestException $e) {
                if ($i === count($models) - 1) {
                    throw $e;
                }
            }
        }

        $text = collect($response->json('steps', []))
            ->where('type', 'model_output')
            ->flatMap(fn ($step) => $step['content'] ?? [])
            ->pluck('text')
            ->implode('');

        $data = json_decode($text, true);

        if (! is_array($data)) {
            throw new RuntimeException('Gemini returned no readable answer.');
        }

        return $data;
    }
}
