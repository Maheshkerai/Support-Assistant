<?php

namespace MaheshKerai\SupportAssistant\Models;

class Feedback extends BaseModel
{
    public const LIKE = 1;
    public const DISLIKE = -1;

    protected $table = 'ai_support_feedback';
    protected $guarded = [];
    protected $casts = ['rating' => 'integer'];
}
