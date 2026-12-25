<?php

namespace App\Livewire\Assistant;

use App\Actions\Assistant\AskSchoolAssistant;
use App\Exceptions\LlmException;
use App\Models\AiConversation;
use App\Services\SchoolContext;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Assistant')]
class AssistantChat extends Component
{
    public ?int $conversationId = null;

    public string $question = '';

    public ?string $errorMessage = null;

    public function mount(): void
    {
        $this->authorize('viewAny', AiConversation::class);
        $this->conversationId = $this->latestConversation()?->id;
    }

    public function startNew(): void
    {
        $this->authorize('create', AiConversation::class);
        $this->conversationId = null;
        $this->question = '';
        $this->errorMessage = null;
    }

    public function open(int $conversationId): void
    {
        $conversation = AiConversation::query()->findOrFail($conversationId);
        $this->authorize('view', $conversation);
        $this->conversationId = $conversation->id;
        $this->errorMessage = null;
    }

    public function send(AskSchoolAssistant $ask): void
    {
        $this->authorize('create', AiConversation::class);
        $this->errorMessage = null;

        $validated = $this->validate([
            'question' => ['required', 'string', 'max:1000'],
        ]);

        $school = app(SchoolContext::class)->school();
        $conversation = $this->currentConversation() ?? $this->makeConversation();

        try {
            $ask->handle(auth()->user(), $school, $conversation, $validated['question']);
        } catch (LlmException $exception) {
            $this->errorMessage = $exception->getMessage();

            return;
        }

        $this->conversationId = $conversation->id;
        $this->reset('question');
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'question' => 'question',
        ];
    }

    public function render()
    {
        $conversation = $this->currentConversation();

        return view('livewire.assistant.assistant-chat', [
            'conversations' => AiConversation::query()
                ->where('user_id', auth()->id())
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->get(),
            'messages' => $conversation === null
                ? collect()
                : $conversation->messages()->whereIn('role', ['user', 'assistant'])->get(),
        ]);
    }

    private function latestConversation(): ?AiConversation
    {
        return AiConversation::query()
            ->where('user_id', auth()->id())
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->first();
    }

    private function currentConversation(): ?AiConversation
    {
        if ($this->conversationId === null) {
            return null;
        }

        $conversation = AiConversation::query()->find($this->conversationId);

        if ($conversation === null) {
            return null;
        }

        $this->authorize('view', $conversation);

        return $conversation;
    }

    private function makeConversation(): AiConversation
    {
        $conversation = new AiConversation;
        $conversation->school_id = app(SchoolContext::class)->id();
        $conversation->user_id = auth()->id();
        $conversation->save();

        return $conversation;
    }
}
