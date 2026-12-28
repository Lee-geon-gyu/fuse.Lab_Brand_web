<?php

namespace App\Services;

use App\Enums\ReviewKind;
use App\Models\ChecklistItem;
use App\Models\Review;
use App\Models\ReviewPage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * 확인 요청의 내용(문서 장·시안 화면·검수 체크리스트)을 폼 값과 맞춤
 * - 폼에 없는 기존 행은 삭제, 순서는 폼 순서대로 sort_order 갱신
 * - 화면 이미지는 public 디스크 reviews/{id} 에 저장
 */
class ReviewContentSync
{
    public const DISK = 'public';

    /**
     * @param  array<int, array<string, mixed>>  $pages  행: id?, title, content?, image?(UploadedFile), remove_image?
     * @param  array<int, array<string, mixed>>  $checklist  행: id?, label
     */
    public function sync(Review $review, array $pages, array $checklist): void
    {
        if ($review->kind === ReviewKind::Final) {
            $this->syncChecklist($review, $checklist);

            return;
        }

        $this->syncPages($review, $pages);
    }

    /** 확인 요청에 딸린 저장 파일 모두 삭제 (확인 요청·프로젝트 삭제 시) */
    public function deleteFiles(Review $review): void
    {
        $paths = $review->pages()->whereNotNull('image_path')->pluck('image_path')->all();
        Storage::disk(self::DISK)->delete($paths);

        // 서명은 비공개·공개 디스크 어느 쪽에든 있을 수 있음
        if ($review->signature_path) {
            foreach (['local', 'public'] as $disk) {
                Storage::disk($disk)->delete($review->signature_path);
            }
        }
    }

    private function syncPages(Review $review, array $rows): void
    {
        $existing = $review->pages()->get()->keyBy('id');
        $keep = [];

        foreach (array_values($rows) as $order => $row) {
            /** @var ReviewPage|null $page */
            $page = isset($row['id']) ? $existing->get((int) $row['id']) : null;
            $page ??= new ReviewPage(['review_id' => $review->id]);

            $page->fill([
                'title' => $row['title'],
                'content' => $review->kind === ReviewKind::Document ? ($row['content'] ?? null) : null,
                'sort_order' => $order,
            ]);

            if ($review->kind === ReviewKind::Design) {
                $this->applyImage($page, $row['image'] ?? null, (bool) ($row['remove_image'] ?? false), $review);
            }

            $page->save();
            $keep[] = $page->id;
        }

        foreach ($existing->except($keep) as $page) {
            $this->deleteImage($page);
            $page->delete();
        }
    }

    private function applyImage(ReviewPage $page, mixed $file, bool $remove, Review $review): void
    {
        if ($file instanceof UploadedFile) {
            $this->deleteImage($page);
            $page->image_path = $file->store("reviews/{$review->id}", self::DISK);
        } elseif ($remove) {
            $this->deleteImage($page);
            $page->image_path = null;
        }
    }

    private function deleteImage(ReviewPage $page): void
    {
        if ($page->image_path) {
            Storage::disk(self::DISK)->delete($page->image_path);
        }
    }

    private function syncChecklist(Review $review, array $rows): void
    {
        $existing = $review->checklistItems()->get()->keyBy('id');
        $keep = [];

        foreach (array_values($rows) as $order => $row) {
            /** @var ChecklistItem|null $item */
            $item = isset($row['id']) ? $existing->get((int) $row['id']) : null;
            $item ??= new ChecklistItem(['review_id' => $review->id]);
            $item->fill(['label' => $row['label'], 'sort_order' => $order])->save();
            $keep[] = $item->id;
        }

        $review->checklistItems()->whereNotIn('id', $keep)->delete();
    }
}
