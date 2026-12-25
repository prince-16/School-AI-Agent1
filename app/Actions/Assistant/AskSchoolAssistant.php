<?php

namespace App\Actions\Assistant;

use App\Assistant\SchoolToolRegistry;
use App\Contracts\LlmClient;
use App\Exceptions\LlmException;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\School;
use App\Models\User;
use Illuminate\Support\Str;

class AskSchoolAssistant
{
    public function __construct(
        private LlmClient $llm,
        private SchoolToolRegistry $tools,
    ) {}

    public function handle(User $user, School $school, AiConversation $conversation, string $question): AiMessage
    {
        $question = trim($question);

        $this->store($conversation, $school, 'user', $question);

        $messages = $this->history($conversation);
        $definitions = $this->tools->definitionsFor($user);
        $first = $this->llm->complete($messages, $definitions);
        $usedTool = false;

        if ($first->toolCalls !== []) {
            $usedTool = true;
            $assistantMessage = [
                'role' => 'assistant',
                'content' => $first->content,
                'tool_calls' => array_map(function (array $call): array {
                    $toolCall = [
                        'id' => $call['id'],
                        'type' => 'function',
                        'function' => [
                            'name' => $call['name'],
                            'arguments' => json_encode($call['arguments'], JSON_THROW_ON_ERROR),
                        ],
                    ];

                    if (($call['extra_content'] ?? []) !== []) {
                        $toolCall['extra_content'] = $call['extra_content'];
                    }

                    return $toolCall;
                }, $first->toolCalls),
            ];

            if ($first->extraContent !== []) {
                $assistantMessage['extra_content'] = $first->extraContent;
            }

            $messages[] = $assistantMessage;

            foreach ($first->toolCalls as $call) {
                $result = $this->runTool($user, $call['name'], $call['arguments']);
                $encoded = json_encode($result, JSON_THROW_ON_ERROR);
                $this->store($conversation, $school, 'tool', $encoded, $call['name']);
                $messages[] = [
                    'role' => 'tool',
                    'tool_call_id' => $call['id'],
                    'content' => $encoded,
                ];
            }

            $answer = $this->llm->complete($messages)->content;
        } else {
            $answer = $first->content;
        }

        $answer = trim((string) $answer);

        if ($answer === '') {
            throw new LlmException('The assistant returned an empty answer.');
        }

        if (! $usedTool && $this->looksLikeADataAnswer($answer)) {
            $answer = 'I can only answer school figures from the school records. Please ask the question again.';
        }

        return $this->store($conversation, $school, 'assistant', $answer);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function history(AiConversation $conversation): array
    {
        $messages = [[
            'role' => 'system',
            'content' => implode(' ', [
                'You are the assistant for one school.',
                'Answer in English or Hinglish, matching the user.',
                'For any question about students, enrollment, or fees, call a tool.',
                'Never invent a number, name, fee, or date.',
                'Use only the JSON returned by the tool.',
                'If no student matched, say so.',
                'If more than one student matched, ask which one and list the admission numbers.',
                'If a list is empty, say there are no matching records.',
                'Do not mention tools, SQL, or school ids.',
                'Amounts in the JSON are already calculated. Do not recalculate them.',
            ]),
        ]];

        foreach ($conversation->messages()->whereIn('role', ['user', 'assistant'])->orderBy('id')->get() as $message) {
            $messages[] = [
                'role' => $message->role,
                'content' => $message->content,
            ];
        }

        return $messages;
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    private function runTool(User $user, string $name, array $arguments): array
    {
        $tool = $this->tools->find($name);

        if ($tool === null || ! $tool->allowed($user)) {
            return ['error' => 'You cannot use that school record.'];
        }

        return $tool->handle($arguments);
    }

    private function looksLikeADataAnswer(string $answer): bool
    {
        return str_contains($answer, '₹') || preg_match('/\d{3,}/', $answer) === 1;
    }

    private function store(AiConversation $conversation, School $school, string $role, string $content, ?string $toolName = null): AiMessage
    {
        $message = new AiMessage;
        $message->school_id = $school->id;
        $message->ai_conversation_id = $conversation->id;
        $message->role = $role;
        $message->content = $content;
        $message->tool_name = $toolName;
        $message->save();
        $conversation->touch();

        if ($role === 'user' && $conversation->title === null) {
            $conversation->title = Str::limit($content, 60);
            $conversation->save();
        }

        return $message;
    }
}
