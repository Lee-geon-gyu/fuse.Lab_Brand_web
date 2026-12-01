<?php

namespace App\Services\Pages;

use App\Models\Page;
use App\Models\PageSlot;
use Illuminate\Support\Facades\DB;

/**
 * Blade 소스의 slot() 호출을 읽어 page_slots 를 맞춘다.
 *
 * - 키 앞부분이 페이지 key 와 같은 문구가 그 페이지의 것 (portfolio.hero.title → portfolio)
 * - 기본값·유형·순서는 소스를 따라 갱신. 관리자가 저장한 값(value)은 건드리지 않음
 * - 소스에서 사라진 키: 저장한 값이 없으면 삭제, 있으면 남겨 둠
 */
final class SlotSynchronizer
{
    public function __construct(
        private readonly PageFiles $files,
        private readonly SlotScanner $scanner,
    ) {}

    /**
     * 모든 Blade 페이지 동기화
     *
     * @return array{pages: int, added: int, updated: int, removed: int, orphans: list<string>} orphans = 어느 페이지에도 속하지 않은 키 앞부분
     */
    public function syncAll(): array
    {
        $bySlotPrefix = $this->scanFiles($this->files->scanDirFiles());
        $total = ['pages' => 0, 'added' => 0, 'updated' => 0, 'removed' => 0, 'orphans' => []];

        $pages = Page::query()->where('kind', 'blade')->get();
        foreach ($pages as $page) {
            $result = $this->apply($page, $bySlotPrefix[$page->key] ?? []);
            $total['pages']++;
            foreach (['added', 'updated', 'removed'] as $field) {
                $total[$field] += $result[$field];
            }
            unset($bySlotPrefix[$page->key]);
        }

        $total['orphans'] = array_keys($bySlotPrefix);

        return $total;
    }

    /**
     * 한 페이지만 동기화 (custom 페이지는 문구가 없으므로 건너뜀)
     *
     * @return array{added: int, updated: int, removed: int, keys: list<string>} keys = 소스에서 찾은 키
     */
    public function syncPage(Page $page): array
    {
        if ($page->kind !== 'blade') {
            return ['added' => 0, 'updated' => 0, 'removed' => 0, 'keys' => []];
        }

        $found = $this->scanFiles($this->files->scannable($page))[$page->key] ?? [];

        return $this->apply($page, $found) + ['keys' => array_keys($found)];
    }

    /**
     * @param  list<string>  $files
     * @return array<string, array<string, array{default: string, type: string}>> 페이지 key => 키 => 기본값·유형
     */
    private function scanFiles(array $files): array
    {
        $grouped = [];

        foreach ($files as $file) {
            foreach ($this->scanner->scan($this->files->read($file)) as $key => $slot) {
                $grouped[SlotScanner::prefix($key)][$key] ??= $slot;
            }
        }

        return $grouped;
    }

    /**
     * @param  array<string, array{default: string, type: string}>  $found
     * @return array{added: int, updated: int, removed: int}
     */
    private function apply(Page $page, array $found): array
    {
        return DB::transaction(function () use ($page, $found): array {
            $existing = PageSlot::query()
                ->where('page_id', $page->id)
                ->orWhereIn('key', array_keys($found))
                ->get()
                ->keyBy('key');

            $result = ['added' => 0, 'updated' => 0, 'removed' => 0];
            $order = 0;

            foreach ($found as $key => $slot) {
                $attributes = [
                    'page_id' => $page->id,
                    'type' => $slot['type'],
                    'default_value' => $slot['default'],
                    'sort_order' => $order++,
                ];

                $row = $existing->get($key);
                if ($row === null) {
                    PageSlot::query()->create($attributes + ['key' => $key]);
                    $result['added']++;
                } elseif ($row->fill($attributes)->isDirty()) {
                    $row->save();
                    $result['updated']++;
                }
            }

            foreach ($existing as $key => $row) {
                if ((int) $row->page_id === (int) $page->id && ! isset($found[$key]) && $row->value === null) {
                    $row->delete();
                    $result['removed']++;
                }
            }

            return $result;
        });
    }
}
