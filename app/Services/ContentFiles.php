<?php

namespace App\Services;

use App\Models\Board;
use App\Models\Portfolio;
use App\Models\Post;
use Illuminate\Support\Facades\Storage;

/** 게시글·포트폴리오가 쓰던 업로드 파일 정리 */
class ContentFiles
{
    /** 글의 커버 이미지와 첨부파일(파일·행)을 지움 */
    public static function purgePost(Post $post): void
    {
        if ($post->cover_path) {
            Storage::disk('public')->delete($post->cover_path);
        }

        foreach ($post->attachments()->get() as $attachment) {
            Storage::disk($attachment->disk)->delete($attachment->path);
            $attachment->delete();
        }
    }

    /** 게시판 삭제 전: 소속 글(휴지통 포함)의 파일과 첨부 정리. 글 행은 외래키 cascade 로 지워짐 */
    public static function purgeBoard(Board $board): void
    {
        $board->posts()->withTrashed()->each(fn (Post $post) => self::purgePost($post));
    }

    public static function purgePortfolioImages(Portfolio $portfolio): void
    {
        foreach (['thumbnail', 'hero', 'detail'] as $field) {
            if ($portfolio->{$field.'_path'}) {
                Storage::disk('public')->delete($portfolio->{$field.'_path'});
            }
        }
    }
}
