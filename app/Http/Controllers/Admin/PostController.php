<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BoardType;
use App\Enums\PostStatus;
use App\Http\Controllers\Admin\Concerns\RemembersList;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PostBulkRequest;
use App\Http\Requests\Admin\PostImageRequest;
use App\Http\Requests\Admin\PostRequest;
use App\Http\Requests\Admin\PostVisibilityRequest;
use App\Models\Board;
use App\Models\Portfolio;
use App\Models\Post;
use App\Services\HtmlSanitizer;
use App\Services\PostPublishing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/** 게시판 글 목록 · 작성 · 수정 · 삭제 · 일괄 처리 (포트폴리오 유형은 PortfolioController, 표 유형은 BoardTableController) */
class PostController extends Controller
{
    use RemembersList;

    private const PER_PAGE = 20;

    public function index(Request $request): View|RedirectResponse
    {
        $boards = Board::query()->orderBy('sort_order')->orderBy('id')->get();

        $current = null;
        if ($request->filled('board')) {
            $current = $boards->firstWhere('key', $request->query('board'));
            abort_unless($current, 404);

            if ($current->type === BoardType::Portfolio) {
                return redirect()->route('admin.portfolios.index', ['board' => $current->key]);
            }
            if ($current->type === BoardType::Table) {
                return redirect()->route('admin.boards.table.edit', $current);
            }
        }

        $query = Post::query()
            ->with(['board', 'user'])
            ->whereHas('board', fn ($q) => $q->where('type', BoardType::List->value));

        if ($current) {
            $query->where('board_id', $current->id);
        }
        $total = (clone $query)->count();

        if ($q = trim((string) $request->query('q'))) {
            $like = '%'.addcslashes($q, '%_\\').'%';
            $field = $request->query('field', 'all');
            $query->where(function ($w) use ($like, $field) {
                if ($field === 'author') {
                    $w->whereHas('user', fn ($u) => $u->where('name', 'like', $like));

                    return;
                }
                $w->where('title', 'like', $like);
                if ($field !== 'title') {
                    $w->orWhere('body', 'like', $like);
                }
            });
        }

        if ($request->boolean('visible')) {
            $query->whereIn('status', [PostStatus::Published->value, PostStatus::Scheduled->value]);
        } elseif (PostStatus::tryFrom((string) $request->query('status'))) {
            $query->where('status', $request->query('status'));
        }

        $posts = $query->orderByDesc('is_pinned')->orderByRaw('COALESCE(published_at, created_at) DESC')->orderByDesc('id')->paginate(self::PER_PAGE)->withQueryString();

        // 마지막 페이지의 마지막 항목을 지우면 앞 페이지로 (안내 문구는 유지)
        if ($posts->isEmpty() && $posts->currentPage() > 1) {
            $request->session()->reflash();

            return redirect($posts->url($posts->lastPage()));
        }

        $this->rememberList($request, 'admin.posts.index');

        return view('admin.posts.index', [
            'boards' => $boards,
            'current' => $current,
            'posts' => $posts,
            'total' => $total,
        ]);
    }

    public function create(Request $request): View
    {
        $boards = $this->writableBoards();
        $post = new Post([
            'board_id' => $boards->firstWhere('key', $request->query('board'))?->id ?? $boards->first()?->id,
            'status' => PostStatus::Published,
        ]);

        return view('admin.posts.form', ['post' => $post, 'boards' => $boards, 'portfolios' => $this->linkablePortfolios(), 'listUrl' => $this->postListUrl($boards->firstWhere('id', $post->board_id))]);
    }

    public function store(PostRequest $request): RedirectResponse
    {
        $post = new Post;
        $this->persist($post, $request);

        return redirect()->route('admin.posts.edit', $post)->with('status', $this->savedMessage($post));
    }

    public function edit(Post $post): View
    {
        abort_unless($post->board->type === BoardType::List, 404);
        $post->load('attachments');

        return view('admin.posts.form', ['post' => $post, 'boards' => $this->writableBoards(), 'portfolios' => $this->linkablePortfolios(), 'listUrl' => $this->postListUrl($post->board)]);
    }

    public function update(PostRequest $request, Post $post): RedirectResponse
    {
        $this->persist($post, $request);

        return redirect()->route('admin.posts.edit', $post)->with('status', $this->savedMessage($post));
    }

    public function destroy(Post $post): RedirectResponse
    {
        $board = $post->board;
        $post->delete();

        return redirect($this->postListUrl($board))->with('status', '글을 삭제했습니다.');
    }

    /** 목록의 노출 토글 (JSON) */
    public function visibility(PostVisibilityRequest $request, Post $post): JsonResponse
    {
        $this->applyVisibility($post, $request->boolean('visible'));

        return response()->json(['status' => $post->status->value, 'label' => $post->status->label()]);
    }

    public function bulk(PostBulkRequest $request): RedirectResponse
    {
        $posts = Post::query()
            ->whereIn('id', $request->validated('selected'))
            ->whereHas('board', fn ($q) => $q->where('type', BoardType::List->value))
            ->get();

        $action = $request->validated('action');
        foreach ($posts as $post) {
            $action === 'delete' ? $post->delete() : $this->applyVisibility($post, $action === 'show');
        }

        $label = ['show' => '노출', 'hide' => '숨김', 'delete' => '삭제'][$action];

        return back()->with('status', "{$posts->count()}건을 {$label} 처리했습니다.");
    }

    /** 본문 에디터 이미지 업로드. 저장 경로는 도메인 없는 주소로 돌려줌 */
    public function image(PostImageRequest $request): JsonResponse
    {
        $path = $request->file('image')->store('posts/images', 'public');

        return response()->json(['url' => '/storage/'.$path]);
    }

    private function persist(Post $post, PostRequest $request): void
    {
        $data = $request->validated();
        $state = PostPublishing::resolve($request->isVisible(), $request->publishAt());

        $post->fill([
            'board_id' => $data['board_id'],
            'title' => $data['title'],
            'subtitle' => $data['subtitle'] ?? null,
            'portfolio_id' => $data['portfolio_id'] ?? null,
            'body' => app(HtmlSanitizer::class)->clean($data['body'] ?? ''),
            'is_pinned' => $request->boolean('is_pinned'),
            'status' => $state['status'],
            'published_at' => $state['published_at'],
        ]);
        if (! $post->exists) {
            $post->user_id = $request->user()->id;
        }

        if ($request->boolean('remove_cover') && $post->cover_path) {
            Storage::disk('public')->delete($post->cover_path);
            $post->cover_path = null;
        }
        if ($cover = $request->file('cover')) {
            if ($post->cover_path) {
                Storage::disk('public')->delete($post->cover_path);
            }
            $post->cover_path = $cover->store('posts/covers', 'public');
        }

        $post->save();

        foreach ($post->attachments()->whereIn('id', $data['remove_attachments'] ?? [])->get() as $attachment) {
            Storage::disk($attachment->disk)->delete($attachment->path);
            $attachment->delete();
        }

        /** @var UploadedFile $file */
        foreach ($request->file('attachments', []) as $file) {
            $post->attachments()->create([
                'user_id' => $request->user()->id,
                'disk' => 'public',
                'path' => $file->store('posts/attachments', 'public'),
                'original_name' => $file->getClientOriginalName(),
                'mime' => $file->getClientMimeType(),
                'size' => $file->getSize(),
            ]);
        }
    }

    private function applyVisibility(Post $post, bool $visible): void
    {
        $state = PostPublishing::resolve($visible, $post->published_at);
        $post->update($state);
    }

    private function savedMessage(Post $post): string
    {
        return match ($post->status) {
            PostStatus::Draft => '임시저장했습니다. 사이트에는 보이지 않습니다.',
            PostStatus::Scheduled => '예약 게시로 저장했습니다. '.$post->published_at->format('Y.m.d H:i').' 부터 노출됩니다.',
            PostStatus::Published => '저장했습니다.',
        };
    }

    /** 글에 연결할 수 있는 포트폴리오 (제목순) */
    private function linkablePortfolios()
    {
        return Portfolio::query()->orderBy('title')->get(['id', 'title']);
    }

    private function postListUrl(?Board $board): string
    {
        return $this->listUrl('admin.posts.index', $board ? ['board' => $board->key] : []);
    }

    private function writableBoards()
    {
        return Board::query()->where('type', BoardType::List->value)->orderBy('sort_order')->orderBy('id')->get();
    }
}
