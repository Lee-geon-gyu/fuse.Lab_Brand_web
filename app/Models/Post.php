<?php

namespace App\Models;

use App\Enums\PostStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['board_id', 'user_id', 'title', 'subtitle', 'portfolio_id', 'body', 'data', 'cover_path', 'status', 'is_pinned', 'views', 'sort_order', 'published_at'])]
class Post extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'status' => PostStatus::class,
            'is_pinned' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function board(): BelongsTo
    {
        return $this->belongsTo(Board::class);
    }

    public function portfolio(): BelongsTo
    {
        return $this->belongsTo(Portfolio::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    /** 사이트에 보이는 글: 게시 상태이거나 예약 시각이 지난 글 */
    public function scopeVisible(Builder $query): void
    {
        $query->whereIn('status', [PostStatus::Published, PostStatus::Scheduled])
            ->where(fn (Builder $q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }
}
