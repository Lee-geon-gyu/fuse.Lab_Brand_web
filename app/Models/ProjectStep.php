<?php

namespace App\Models;

use App\Enums\ProjectStep as Step;
use App\Enums\StepStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['project_id', 'step_no', 'status', 'starts_on', 'ends_on', 'completed_on'])]
class ProjectStep extends Model
{
    protected function casts(): array
    {
        return [
            'step_no' => Step::class,
            'status' => StepStatus::class,
            'starts_on' => 'date',
            'ends_on' => 'date',
            'completed_on' => 'date',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
