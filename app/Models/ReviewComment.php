<?php

namespace App\Models;

use App\Enums\CommentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['review_id', 'review_page_id', 'user_id', 'pos_x', 'pos_y', 'anchor', 'quote', 'body', 'status'])]
class ReviewComment extends Model
{
    protected function casts(): array
    {
        return [
            'status' => CommentStatus::class,
            'pos_x' => 'float',
            'pos_y' => 'float',
        ];
    }

    public function review(): BelongsTo
    {
        return $this->belongsTo(Review::class);
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(ReviewPage::class, 'review_page_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
