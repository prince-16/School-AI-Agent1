<?php

namespace Database\Factories;

use App\Models\AiConversation;
use App\Models\AiMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiMessage>
 */
class AiMessageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'role' => 'user',
            'content' => 'How many students are enrolled?',
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (AiMessage $message): void {
            if ($message->school_id && $message->ai_conversation_id) {
                return;
            }

            $conversation = AiConversation::factory()->create();
            $message->school_id = $conversation->school_id;
            $message->ai_conversation_id = $conversation->id;
        });
    }
}
