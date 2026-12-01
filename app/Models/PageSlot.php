<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['page_id', 'key', 'type', 'default_value', 'value', 'sort_order'])]
class PageSlot extends Model
{
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    public function resolved(): ?string
    {
        return $this->value ?? $this->default_value;
    }
}
