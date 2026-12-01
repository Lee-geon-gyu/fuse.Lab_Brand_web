<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['session_key', 'ip_address', 'message_count', 'converted'])]
class ChatbotConversation extends Model
{
    protected function casts(): array
    {
        return [
            'converted' => 'boolean',
        ];
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatbotMessage::class)->orderBy('id');
    }
}
