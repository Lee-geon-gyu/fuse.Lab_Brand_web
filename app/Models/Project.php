<?php

namespace App\Models;

use App\Enums\ProjectStatus;
use App\Enums\ProjectStep as Step;
use App\Enums\ReviewStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['customer_id', 'manager_id', 'title', 'current_step', 'progress', 'status', 'kickoff_on', 'opens_on', 'estimate_amount', 'estimate_note', 'staging_url', 'site_url', 'maintenance_starts_on', 'maintenance_ends_on'])]
class Project extends Model
{
    protected function casts(): array
    {
        return [
            'current_step' => Step::class,
            'status' => ProjectStatus::class,
            'kickoff_on' => 'date',
            'opens_on' => 'date',
            'maintenance_starts_on' => 'date',
            'maintenance_ends_on' => 'date',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function steps(): HasMany
    {
        return $this->hasMany(ProjectStep::class)->orderBy('step_no');
    }

    public function updates(): HasMany
    {
        return $this->hasMany(ProjectUpdate::class)->latest();
    }

    public function files(): HasMany
    {
        return $this->hasMany(ProjectFile::class)->latest();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ProjectPayment::class)->orderBy('sort_order');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function issueReports(): HasMany
    {
        return $this->hasMany(IssueReport::class)->latest();
    }

    public function maintenanceRequests(): HasMany
    {
        return $this->hasMany(MaintenanceRequest::class)->latest();
    }

    /** 고객 응답을 기다리는 가장 최근 확인 요청 */
    public function pendingReview(): ?Review
    {
        return $this->reviews()->where('status', ReviewStatus::Pending)->latest('id')->first();
    }
}
