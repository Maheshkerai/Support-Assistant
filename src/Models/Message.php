<?php

namespace MaheshKerai\SupportAssistant\Models;

class Message extends BaseModel
{
    protected $table = 'ai_support_messages';
    protected $guarded = [];
    protected $casts = ['sources' => 'array'];
}
