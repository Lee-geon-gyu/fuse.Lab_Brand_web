<?php

namespace App\Services\Pages;

use App\Models\Page;
use App\Models\PageRevision;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use ParseError;
use Throwable;

/**
 * 기존(Blade) 페이지의 소스 파일 직접 편집.
 * 편집 대상은 PageFiles::editable() 목록으로만 제한하고, 저장 전 Blade 컴파일 결과를 PHP 문법 검사한 뒤
 * 바뀌기 전 내용을 page_revisions 에 백업하고 쓴다 (검사에서 실패하면 파일·백업 모두 그대로).
 */
final class PageSourceEditor
{
    public function __construct(private readonly PageFiles $files) {}

    /** config 가 켜져 있고 허용한 APP_ENV 일 때만 */
    public function enabled(): bool
    {
        return config('pages.source_edit') === true
            && in_array(app()->environment(), (array) config('pages.source_edit_environments'), true);
    }

    /**
     * 편집 화면에서 보낸 소스 저장
     *
     * @param  string|null  $hash  편집을 시작할 때 파일의 sha1. 그 사이 파일이 바뀌었으면 거부
     * @return bool 바뀐 내용이 있어 저장했는지
     *
     * @throws SourceEditException
     */
    public function save(Page $page, string $file, string $source, ?string $hash, ?User $user): bool
    {
        [$path, $current] = $this->target($page, $file);

        if ($hash !== null && ! hash_equals(sha1($current), $hash)) {
            throw new SourceEditException('편집하는 동안 파일이 바뀌었습니다. 소스를 복사해 두고 새로고침한 뒤 다시 적용해 주세요.');
        }

        $source = $this->matchFileFormat($source, $current);

        if ($source === $current) {
            return false;
        }

        $this->write($page, $file, $path, $current, $source, $user);

        return true;
    }

    /**
     * 백업으로 되돌림 (지금 파일도 백업에 남김)
     *
     * @return bool 되돌려서 바뀐 내용이 있는지
     *
     * @throws SourceEditException
     */
    public function restore(Page $page, PageRevision $revision, ?User $user): bool
    {
        if ((int) $revision->page_id !== (int) $page->id || $revision->file === null) {
            throw new SourceEditException('백업을 찾을 수 없습니다.');
        }

        [$path, $current] = $this->target($page, $revision->file);

        if ($revision->source === $current) {
            return false;
        }

        $this->write($page, $revision->file, $path, $current, $revision->source, $user);

        return true;
    }

    /**
     * Blade 컴파일 결과의 PHP 문법 오류 (없으면 null). 코드는 실행하지 않고 파싱만 함
     */
    public function syntaxError(string $source): ?string
    {
        try {
            token_get_all(Blade::compileString($source), TOKEN_PARSE);
        } catch (ParseError $error) {
            return "문법 오류 (컴파일된 PHP {$error->getLine()}번째 줄): {$error->getMessage()}";
        } catch (Throwable $error) {
            return 'Blade 컴파일 오류: '.$error->getMessage();
        }

        return null;
    }

    /**
     * 브라우저(CRLF)·TrimStrings 미들웨어(앞뒤 공백 제거)로 달라진 줄바꿈·앞뒤 공백을 파일의 원래 형식에 맞춰
     * 고치지 않은 부분이 변경으로 잡히지 않게 함
     */
    private function matchFileFormat(string $source, string $current): string
    {
        $normalized = str_replace("\r\n", "\n", $current);
        $lead = substr($normalized, 0, strspn($normalized, " \t\n"));
        $trail = substr($normalized, strlen(rtrim($normalized, " \t\n")));

        $source = $lead.trim(str_replace("\r\n", "\n", $source)).$trail;

        return str_contains($current, "\r\n") ? str_replace("\n", "\r\n", $source) : $source;
    }

    /** @return Collection<int, PageRevision> 최신순 */
    public function revisions(Page $page, ?string $file = null, int $limit = 10): Collection
    {
        return PageRevision::query()
            ->with('user:id,name')
            ->where('page_id', $page->id)
            ->when($file !== null, fn ($query) => $query->where('file', $file))
            ->latest('id')
            ->limit($limit)
            ->get(['id', 'page_id', 'user_id', 'file', 'created_at', DB::raw('LENGTH(source) as size')]);
    }

    /**
     * @return array{0: string, 1: string} [실제 경로, 현재 내용]
     *
     * @throws SourceEditException
     */
    private function target(Page $page, string $file): array
    {
        $path = $this->files->editablePath($page, $file);
        if ($path === null) {
            throw new SourceEditException('편집할 수 없는 파일입니다.');
        }

        return [$path, (string) file_get_contents($path)];
    }

    /** @throws SourceEditException */
    private function write(Page $page, string $file, string $path, string $current, string $source, ?User $user): void
    {
        if (strlen($source) > (int) config('pages.code_max')) {
            throw new SourceEditException('소스는 '.number_format((int) config('pages.code_max')).'바이트 이내여야 합니다.');
        }

        if (($error = $this->syntaxError($source)) !== null) {
            throw new SourceEditException($error.' — 저장하지 않았습니다.');
        }

        DB::transaction(function () use ($page, $file, $path, $current, $source, $user): void {
            PageRevision::query()->create([
                'page_id' => $page->id,
                'user_id' => $user?->id,
                'file' => $file,
                'source' => $current,
            ]);

            $this->prune($page, $file);

            if (@file_put_contents($path, $source, LOCK_EX) === false) {
                throw new SourceEditException('파일을 쓸 수 없습니다 (서버 쓰기 권한 확인). 저장하지 않았습니다.');
            }
        });

        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($path, true);
        }
    }

    /** 파일별 백업을 최근 N 개만 남김 */
    private function prune(Page $page, string $file): void
    {
        $old = PageRevision::query()
            ->where('page_id', $page->id)
            ->where('file', $file)
            ->latest('id')
            ->offset((int) config('pages.revision_keep'))
            ->limit(1000)
            ->pluck('id');

        if ($old->isNotEmpty()) {
            PageRevision::query()->whereIn('id', $old)->delete();
        }
    }
}
