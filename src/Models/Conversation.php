<?php

namespace MaheshKerai\SupportAssistant\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class Conversation extends BaseModel
{
    protected $table = 'ai_support_conversations';
    protected $guarded = [];
    protected $casts = ['metadata' => 'array'];

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, 'conversation_id');
    }
}
