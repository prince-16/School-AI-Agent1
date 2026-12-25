<?php

namespace App\Policies;

use App\Enums\SchoolPermission;
use App\Models\AiConversation;
use App\Models\User;
use App\Services\SchoolContext;

class AiConversationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasSchoolPermission(SchoolPermission::AssistantUse);
    }

    public function view(User $user, AiConversation $conversation): bool
    {
        return $this->viewAny($user)
            && $conversation->user_id === $user->id
            && app(SchoolContext::class)->id() === $conversation->school_id;
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }
}
