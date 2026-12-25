<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Database\Factories\AiMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['role', 'content', 'tool_name'])]
class AiMessage extends Model
{
    /** @use HasFactory<AiMessageFactory> */
    use BelongsToSchool, HasFactory;

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(AiConversation::class, 'ai_conversation_id');
    }
}
