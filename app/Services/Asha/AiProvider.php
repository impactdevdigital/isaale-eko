<?php

namespace App\Services\Asha;

/**
 * One AI company Asha can think with. Staff choose which in Store Settings.
 */
interface AiProvider
{
    public function configured(): bool;

    /**
     * Answer as JSON matching $schema.
     *
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>
     *
     * @throws \Throwable when the provider fails or returns something unusable
     */
    public function reply(string $instructions, string $conversation, array $schema): array;
}
