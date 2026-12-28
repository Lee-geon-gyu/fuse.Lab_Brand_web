<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\RemembersList;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PageStoreRequest;
use App\Http\Requests\Admin\PageUpdateRequest;
use App\Models\Page;
use App\Services\Pages\PageFiles;
use App\Services\Pages\PageSourceEditor;
use App\Services\Pages\SlotSynchronizer;
use App\Support\Slots;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PageController extends Controller
{
    use RemembersList;

    private const TABS = ['slots', 'html', 'css', 'js', 'source', 'settings'];

    /** 목록: 기존(Blade) 페이지 + 만든 페이지. ?kind=blade|custom 으로 거름 */
    public function index(Request $request): View
    {
        $pages = Page::query()
            ->select(['id', 'key', 'title', 'path', 'kind', 'is_published', 'updated_at'])
            ->withCount('slots')
            ->orderBy('kind')
            ->orderBy('id')
            ->get();

        $kind = in_array($request->query('kind'), ['blade', 'custom'], true) ? $request->query('kind') : null;

        $this->rememberList($request, 'admin.pages.index');

        return view('admin.pages.index', [
            'pages' => $kind ? $pages->where('kind', $kind) : $pages,
            'kind' => $kind,
            'counts' => [
                'all' => $pages->count(),
                'blade' => $pages->where('kind', 'blade')->count(),
                'custom' => $pages->where('kind', 'custom')->count(),
            ],
        ]);
    }

    /** 만든 페이지 추가 (숨김 상태로 시작) */
    public function store(PageStoreRequest $request): RedirectResponse
    {
        $slug = $request->validated('slug');

        $page = Page::query()->create([
            'key' => $slug,
            'title' => $request->validated('title'),
            'path' => '/page/'.$slug,
            'kind' => 'custom',
            'html' => '',
            'css' => '',
            'js' => '',
            'is_published' => false,
            'updated_by' => $request->user()->id,
        ]);

        return redirect()->route('admin.pages.edit', $page)->with('status', '서브페이지를 만들었습니다. 숨김 상태로 시작하니 내용을 채운 뒤 설정 탭에서 공개해 주세요.');
    }

    /** 모든 Blade 페이지의 문구를 소스에서 다시 읽음 (크론 대신 관리자 버튼) */
    public function syncSlots(SlotSynchronizer $synchronizer): RedirectResponse
    {
        $result = $synchronizer->syncAll();

        return redirect()->route('admin.pages.index')->with(
            'status',
            "문구를 다시 읽었습니다. (추가 {$result['added']} · 갱신 {$result['updated']} · 삭제 {$result['removed']})",
        );
    }

    public function edit(Request $request, Page $page, SlotSynchronizer $synchronizer, PageSourceEditor $sourceEditor, PageFiles $files): View
    {
        // 열 때 이 페이지의 문구만 소스에서 다시 읽음
        $found = $synchronizer->syncPage($page)['keys'];

        $page->load(['slots', 'editor:id,name']);

        $isBlade = $page->kind === 'blade';
        $sourceEnabled = $isBlade && $sourceEditor->enabled();
        $tabs = $this->tabs($page, $sourceEnabled);
        $tab = in_array($request->query('tab'), $tabs, true) ? $request->query('tab') : $tabs[0];

        $editable = $files->editable($page);
        $file = in_array($request->query('file'), $editable, true) ? $request->query('file') : ($editable[0] ?? null);
        $source = $sourceEnabled && $file !== null ? $files->read($file) : null;

        return view('admin.pages.edit', [
            'page' => $page,
            'listUrl' => $this->listUrl('admin.pages.index'),
            'tabs' => $tabs,
            'tab' => $tab,
            'foundKeys' => $found,
            'sourceEnabled' => $sourceEnabled,
            'editable' => $editable,
            'file' => $file,
            'source' => $source,
            'sourceHash' => $source === null ? null : sha1($source),
            'revisions' => $sourceEnabled && $file !== null ? $sourceEditor->revisions($page, $file) : collect(),
            'backupCount' => $isBlade ? $page->revisions()->count() : 0,
            'lastBackup' => $isBlade ? $page->revisions()->first(['id', 'created_at'])?->created_at : null,
        ]);
    }

    public function update(PageUpdateRequest $request, Page $page): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($page, $data, $request): void {
            if ($page->kind === 'custom') {
                $page->key = $data['slug'];
                $page->path = '/page/'.$data['slug'];
                $page->is_published = (bool) $data['is_published'];

                $meta = (array) $page->meta;
                foreach (['seo_title', 'seo_description'] as $field) {
                    $value = $data[$field] ?? null;
                    if ($value === null) {
                        unset($meta[$field]);
                    } else {
                        $meta[$field] = $value;
                    }
                }
                $page->meta = $meta === [] ? null : $meta;
            }

            $page->title = $data['title'];
            $page->html = $data['html'] ?? '';
            $page->css = $data['css'] ?? '';
            $page->js = $data['js'] ?? '';
            $page->updated_by = $request->user()->id;
            $page->updated_at = now();
            $page->save();

            $this->saveSlots($page, (array) ($data['slots'] ?? []));
        });

        app(Slots::class)->flush();

        return redirect()
            ->route('admin.pages.edit', array_filter(['page' => $page, 'tab' => $data['tab'] ?? null]))
            ->with('status', '저장했습니다.');
    }

    /** 만든 페이지만 삭제 (기존 Blade 페이지는 삭제 불가) */
    public function destroy(Page $page): RedirectResponse
    {
        abort_if($page->kind !== 'custom', 403, '기존 페이지는 삭제할 수 없습니다.');

        $page->delete();

        return redirect($this->listUrl('admin.pages.index'))->with('status', "‘{$page->title}’ 페이지를 삭제했습니다.");
    }

    /** @return list<string> 이 페이지에서 보이는 탭 */
    private function tabs(Page $page, bool $sourceEnabled): array
    {
        if ($page->kind === 'custom') {
            return ['html', 'css', 'js', 'settings'];
        }

        return array_values(array_filter(self::TABS, fn (string $tab): bool => $tab !== 'source' || $sourceEnabled));
    }

    /**
     * 문구 값 저장. 비었거나 기본값과 같으면 null (기본값 사용). 이 페이지에 없는 id 는 무시
     *
     * @param  array<int|string, string|null>  $input  문구 id => 값
     */
    private function saveSlots(Page $page, array $input): void
    {
        foreach ($page->slots as $slot) {
            if (! array_key_exists($slot->id, $input)) {
                continue;
            }

            $value = str_replace("\r\n", "\n", (string) $input[$slot->id]);
            $value = $slot->type === 'text' ? trim($value) : rtrim($value);

            $slot->value = ($value === '' || $value === $slot->default_value) ? null : $value;
            $slot->save();
        }
    }
}
