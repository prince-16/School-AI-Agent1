<?php

namespace App\Contracts;

use App\Assistant\LlmResponse;

interface LlmClient
{
    /**
     * @param  list<array<string, mixed>>  $messages
     * @param  list<array<string, mixed>>  $tools
     */
    public function complete(array $messages, array $tools = []): LlmResponse;
}
