<?php

namespace App\Console\Commands;

use App\Models\Page;
use App\Services\Pages\SlotSynchronizer;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('pages:sync-slots {page? : 페이지 key (생략하면 모든 Blade 페이지)}')]
#[Description('Blade 소스의 slot() 호출을 읽어 관리자 문구(page_slots)를 맞춤')]
class SyncPageSlots extends Command
{
    public function handle(SlotSynchronizer $synchronizer): int
    {
        if ($key = $this->argument('page')) {
            $page = Page::query()->where('kind', 'blade')->where('key', $key)->first();
            if ($page === null) {
                $this->error("Blade 페이지를 찾을 수 없습니다: {$key}");

                return self::FAILURE;
            }

            $result = $synchronizer->syncPage($page);
            $this->info("{$page->key}: 문구 ".count($result['keys']).'개 (추가 '.$result['added'].' · 갱신 '.$result['updated'].' · 삭제 '.$result['removed'].')');

            return self::SUCCESS;
        }

        $result = $synchronizer->syncAll();
        $this->info("페이지 {$result['pages']}개 (추가 {$result['added']} · 갱신 {$result['updated']} · 삭제 {$result['removed']})");

        if ($result['orphans']) {
            $this->warn('등록된 페이지가 없는 문구 키 앞부분: '.implode(', ', $result['orphans']));
        }

        return self::SUCCESS;
    }
}
