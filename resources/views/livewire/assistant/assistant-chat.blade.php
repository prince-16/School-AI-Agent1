<div class="space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Assistant</h1>
            <p class="mt-1 text-sm text-slate-500">Ask in English or Hinglish. Answers come from this school’s records only.</p>
        </div>
        <x-form.button type="button" variant="secondary" wire:click="startNew">New chat</x-form.button>
    </div>

    @if ($errorMessage)
        <p class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $errorMessage }}</p>
    @endif

    <div class="grid gap-6 lg:grid-cols-[16rem_1fr]">
        <aside class="space-y-2">
            <h2 class="text-sm font-semibold text-slate-900">Earlier chats</h2>
            @forelse ($conversations as $conversation)
                <button type="button" wire:click="open({{ $conversation->id }})" class="block w-full rounded-md border border-slate-200 bg-white px-3 py-2 text-left text-sm text-slate-700 hover:bg-slate-50">
                    {{ $conversation->title ?? 'New chat' }}
                </button>
            @empty
                <p class="text-sm text-slate-500">No chats yet.</p>
            @endforelse
        </aside>

        <section class="space-y-4 rounded-lg border border-slate-200 bg-white p-4">
            <div class="space-y-3">
                @forelse ($messages as $message)
                    <div class="{{ $message->role === 'user' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-900' }} rounded-lg px-4 py-3 text-sm">
                        <p class="text-xs {{ $message->role === 'user' ? 'text-slate-300' : 'text-slate-500' }}">{{ $message->role === 'user' ? 'You' : 'Assistant' }}</p>
                        <p class="mt-1 whitespace-pre-wrap">{{ $message->content }}</p>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Ask about a student’s fee, pending fees, this month’s collection, or how many students are enrolled.</p>
                @endforelse
            </div>

            <form wire:submit="send" class="space-y-3">
                <label for="question" class="block text-sm font-medium text-slate-700">Question</label>
                <textarea id="question" wire:model="question" rows="3" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900" placeholder="Tarun ne kitni fee di hai?"></textarea>
                @error('question')
                    <p class="text-sm text-red-700">{{ $message }}</p>
                @enderror
                <x-form.button>Ask</x-form.button>
            </form>
        </section>
    </div>
</div>
