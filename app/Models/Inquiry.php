<?php

namespace App\Models;

use App\Enums\InquiryStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'company', 'email', 'phone', 'budget', 'schedule', 'category', 'message', 'privacy_agreed', 'status', 'admin_memo', 'handled_by', 'ip_address', 'user_agent'])]
class Inquiry extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'status' => InquiryStatus::class,
            'privacy_agreed' => 'boolean',
        ];
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
