<?php

namespace App\Services\Asha;

use Anthropic\Client;
use RuntimeException;

/**
 * Anthropic Claude through the official PHP SDK.
 */
class ClaudeProvider implements AiProvider
{
    public function configured(): bool
    {
        return filled(config('services.anthropic.key'));
    }

    public function reply(string $instructions, string $conversation, array $schema): array
    {
        $client = new Client(apiKey: config('services.anthropic.key'));

        $message = $client->messages->create(
            maxTokens: 4000,
            messages: [['role' => 'user', 'content' => $conversation]],
            model: config('services.anthropic.model'),
            system: $instructions,
            outputConfig: [
                'effort' => 'low',
                'format' => ['type' => 'json_schema', 'schema' => $schema],
            ],
            requestOptions: ['timeout' => 30.0, 'maxRetries' => 1],
        );

        if (in_array($message->stopReason, ['refusal', 'max_tokens'], true)) {
            throw new RuntimeException("Claude stopped early: {$message->stopReason}.");
        }

        foreach ($message->content as $block) {
            if ($block->type === 'text' && is_array($data = json_decode($block->text, true))) {
                return $data;
            }
        }

        throw new RuntimeException('Claude returned no readable answer.');
    }
}
