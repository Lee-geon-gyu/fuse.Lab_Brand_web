<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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

    /** 큰 외곽선 글자용 이름: 영문 제목, 한글 제목이면 영문 slug, 자동 slug(project-N)뿐이면 제목 그대로 */
    public function wordmark(): string
    {
        if (preg_match('/^[\x20-\x7e]+$/', $this->title) || preg_match('/^project-\d+(-\d+)?$/', $this->slug)) {
            return $this->title;
        }

        return Str::upper(str_replace('-', ' ', $this->slug));
    }

    /** 한글은 글꼴 획이 겹쳐 외곽선으로 그리면 깨져 보이므로 외곽선은 영문에만 씀 */
    public function hasLatinWordmark(): bool
    {
        return preg_match('/^[\x20-\x7e]+$/', $this->wordmark()) === 1;
    }

    /** 저장된 이미지 경로를 공개 URL 로 (없으면 null) */
    public function imageUrl(string $field): ?string
    {
        $path = $this->{$field.'_path'};

        return $path ? Storage::disk('public')->url($path) : null;
    }
}
