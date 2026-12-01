<?php

namespace MaheshKerai\SupportAssistant\Models;

class Document extends BaseModel
{
    protected $table = 'ai_support_documents';
    protected $guarded = [];

    protected static function booted(): void
    {
        static::saving(function (self $document): void {
            if (is_string($document->url) && $document->url !== '') {
                $document->url_hash = hash('sha256', $document->url);
            }
        });
    }
}
