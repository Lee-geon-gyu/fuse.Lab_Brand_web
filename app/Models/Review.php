<?php

namespace App\Models;

use App\Enums\ProjectStep as Step;
use App\Enums\ReviewKind;
use App\Enums\ReviewStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['project_id', 'step_no', 'kind', 'title', 'version', 'status', 'due_on', 'overall_comment', 'signature_path', 'decided_at', 'decided_by'])]
class Review extends Model
{
    protected function casts(): array
    {
        return [
            'step_no' => Step::class,
            'kind' => ReviewKind::class,
            'status' => ReviewStatus::class,
            'due_on' => 'date',
            'decided_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function pages(): HasMany
    {
        return $this->hasMany(ReviewPage::class)->orderBy('sort_order');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(ReviewComment::class)->orderBy('id');
    }

    public function checklistItems(): HasMany
    {
        return $this->hasMany(ChecklistItem::class)->orderBy('sort_order');
    }

    public function issueReports(): HasMany
    {
        return $this->hasMany(IssueReport::class)->latest();
    }
}
