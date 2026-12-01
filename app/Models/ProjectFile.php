<?php

namespace App\Models;

use App\Enums\ProjectStep as Step;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['project_id', 'step_no', 'title', 'kind', 'path', 'url', 'size'])]
class ProjectFile extends Model
{
    protected function casts(): array
    {
        return [
            'step_no' => Step::class,
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
