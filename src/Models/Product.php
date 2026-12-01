<?php

namespace MaheshKerai\SupportAssistant\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends BaseModel
{
    protected $table = 'ai_support_products';
    protected $guarded = [];
    protected $casts = ['is_active' => 'boolean', 'settings' => 'array'];

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'product_id', 'id');
    }
}
