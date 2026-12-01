<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['project_id', 'label', 'amount', 'status', 'due_note', 'paid_on', 'sort_order'])]
class ProjectPayment extends Model
{
    protected function casts(): array
    {
        return [
            'status' => PaymentStatus::class,
            'paid_on' => 'date',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
