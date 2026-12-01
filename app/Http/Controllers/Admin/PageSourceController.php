<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PageSourceRequest;
use App\Models\Page;
use App\Models\PageRevision;
use App\Services\Pages\PageSourceEditor;
use App\Services\Pages\SourceEditException;
use Illuminate\Http\RedirectResponse;

/** 기존(Blade) 페이지의 소스 파일 편집·백업 되돌리기 (config pages.source_edit 가 꺼져 있으면 403) */
class PageSourceController extends Controller
{
    public function update(PageSourceRequest $request, Page $page, PageSourceEditor $editor): RedirectResponse
    {
        $this->authorizeSource($page, $editor);

        $file = $request->validated('file');
        $back = redirect()->route('admin.pages.edit', ['page' => $page, 'tab' => 'source', 'file' => $file]);

        try {
            $changed = $editor->save($page, $file, $request->validated('source'), $request->validated('hash'), $request->user());
        } catch (SourceEditException $exception) {
            return $back->withInput()->withErrors(['source' => $exception->getMessage()]);
        }

        return $back->with('status', $changed ? '소스를 저장했습니다. 이전 내용은 백업에 남았습니다.' : '바뀐 내용이 없어 저장하지 않았습니다.');
    }

    public function restore(Page $page, PageRevision $revision, PageSourceEditor $editor): RedirectResponse
    {
        $this->authorizeSource($page, $editor);
        abort_unless((int) $revision->page_id === (int) $page->id, 404);

        $back = redirect()->route('admin.pages.edit', ['page' => $page, 'tab' => 'source', 'file' => $revision->file]);

        try {
            $changed = $editor->restore($page, $revision, request()->user());
        } catch (SourceEditException $exception) {
            return $back->withErrors(['source' => $exception->getMessage()]);
        }

        return $back->with('status', $changed ? '백업으로 되돌렸습니다. 되돌리기 전 내용도 백업에 남았습니다.' : '이미 같은 내용입니다.');
    }

    private function authorizeSource(Page $page, PageSourceEditor $editor): void
    {
        abort_unless($editor->enabled(), 403, '소스 편집이 꺼져 있습니다.');
        abort_unless($page->kind === 'blade', 404);
    }
}
