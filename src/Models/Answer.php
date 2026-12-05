<?php

namespace MaheshKerai\SupportAssistant\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Answer extends BaseModel
{
    protected $table = 'ai_support_answers';
    protected $guarded = [];
    protected $casts = [
        'profile' => 'array',
        'documents' => 'array',
        'is_active' => 'boolean',
        'last_reused_at' => 'datetime',
    ];

    public function answerMessage(): BelongsTo
    {
        return $this->belongsTo(Message::class, 'answer_message_id');
    }
}
