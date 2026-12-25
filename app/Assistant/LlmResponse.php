<?php

namespace App\Assistant;

class LlmResponse
{
    /**
     * @param  list<array{id: string, name: string, arguments: array<string, mixed>, extra_content?: array<string, mixed>}>  $toolCalls
     * @param  array<string, mixed>  $extraContent
     */
    public function __construct(
        public readonly ?string $content,
        public readonly array $toolCalls = [],
        public readonly array $extraContent = [],
    ) {}
}
