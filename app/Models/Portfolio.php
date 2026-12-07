<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

#[Fillable(['board_id', 'title', 'project_name', 'slug', 'client', 'type', 'period', 'categories', 'keywords', 'subtitle', 'headline', 'tagline', 'lead', 'overview', 'site_url', 'screen_caption', 'thumbnail_path', 'hero_path', 'detail_path', 'is_published', 'sort_order'])]
class Portfolio extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'categories' => 'array',
            'keywords' => 'array',
            'is_published' => 'boolean',
        ];
    }

    public function board(): BelongsTo
    {
        return $this->belongsTo(Board::class);
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderByDesc('id');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** 저장된 이미지 경로를 공개 URL 로 (없으면 null) */
    public function imageUrl(string $field): ?string
    {
        $path = $this->{$field.'_path'};

        return $path ? Storage::disk('public')->url($path) : null;
    }
}
