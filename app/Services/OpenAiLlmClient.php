<?php

namespace App\Services;

use App\Assistant\LlmResponse;
use App\Contracts\LlmClient;
use App\Exceptions\LlmException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class OpenAiLlmClient implements LlmClient
{
    /**
     * @param  list<array<string, mixed>>  $messages
     * @param  list<array<string, mixed>>  $tools
     */
    public function complete(array $messages, array $tools = []): LlmResponse
    {
        $key = config('services.openai.key');

        if (! filled($key)) {
            throw new LlmException('The assistant is not configured. Add OPENAI_API_KEY to use it.');
        }

        $payload = [
            'model' => config('services.openai.model'),
            'messages' => $messages,
        ];

        if ($tools !== []) {
            $payload['tools'] = $tools;
            $payload['tool_choice'] = 'auto';
        }

        try {
            $response = Http::baseUrl(rtrim((string) config('services.openai.base_url'), '/'))
                ->withToken($key)
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(60)
                ->post('/chat/completions', $payload)
                ->throw();
        } catch (ConnectionException) {
            throw new LlmException('The assistant could not be reached. Try again.');
        } catch (\Throwable) {
            throw new LlmException('The assistant could not answer just now. Try again.');
        }

        $message = $response->json('choices.0.message');

        if (! is_array($message)) {
            throw new LlmException('The assistant returned an empty answer.');
        }

        $toolCalls = [];

        foreach ($message['tool_calls'] ?? [] as $toolCall) {
            if (! is_array($toolCall)) {
                continue;
            }

            $arguments = json_decode((string) ($toolCall['function']['arguments'] ?? '{}'), true);
            $call = [
                'id' => (string) ($toolCall['id'] ?? ''),
                'name' => (string) ($toolCall['function']['name'] ?? ''),
                'arguments' => is_array($arguments) ? $arguments : [],
            ];

            if (isset($toolCall['extra_content']) && is_array($toolCall['extra_content'])) {
                $call['extra_content'] = $toolCall['extra_content'];
            }

            $toolCalls[] = $call;
        }

        $extraContent = $message['extra_content'] ?? [];

        return new LlmResponse(
            $this->textContent($message['content'] ?? null),
            $toolCalls,
            is_array($extraContent) ? $extraContent : [],
        );
    }

    private function textContent(mixed $content): ?string
    {
        if (is_string($content)) {
            return $content;
        }

        if (! is_array($content)) {
            return null;
        }

        $parts = [];

        foreach ($content as $part) {
            if (is_string($part)) {
                $parts[] = $part;
            } elseif (is_array($part) && is_string($part['text'] ?? null)) {
                $parts[] = $part['text'];
            }
        }

        $text = trim(implode('', $parts));

        return $text === '' ? null : $text;
    }
}
