<?php

namespace App\Services;

use App\Enums\PostStatus;
use Illuminate\Support\Carbon;

/** 노출 토글·예약 시각으로 글의 상태와 게시 시각을 정함 (스케줄러 없이 요청 시점에 판단) */
class PostPublishing
{
    /**
     * @return array{status: PostStatus, published_at: ?Carbon}
     */
    public static function resolve(bool $visible, ?Carbon $publishAt = null): array
    {
        if (! $visible) {
            return ['status' => PostStatus::Draft, 'published_at' => $publishAt];
        }

        $publishAt ??= now();

        return [
            'status' => $publishAt->isFuture() ? PostStatus::Scheduled : PostStatus::Published,
            'published_at' => $publishAt,
        ];
    }
}
