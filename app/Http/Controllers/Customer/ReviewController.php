<?php

namespace App\Http\Controllers\Customer;

use App\Enums\DeviceType;
use App\Enums\ProjectStep;
use App\Enums\ReviewKind;
use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Review;
use App\Services\Reviews\ReviewDecisionService;
use App\Services\Reviews\ReviewPresenter;
use App\View\Components\Customer\Subnav;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * 고객 확인 화면: A 문서 확인 · B 화면 리뷰 · C 최종 검수 (확인 요청 종류에 따라 화면이 갈림)
 */
class ReviewController extends Controller
{
    public function __construct(private ReviewPresenter $presenter, private ReviewDecisionService $decisions) {}

    public function show(Request $request, Project $project, Review $review): View
    {
        abort_unless($request->user()->can('view', $project), 404);

        Subnav::remember($project);
        $review->load(['pages', 'checklistItems']);

        return match ($review->kind) {
            ReviewKind::Document => $this->document($project, $review),
            ReviewKind::Design => $this->design($project, $review),
            ReviewKind::Final => $this->final($project, $review),
        };
    }

    private function document(Project $project, Review $review): View
    {
        $comments = $this->presenter->comments($review);
        $counts = collect($comments)->countBy('page_id');
        $next = ProjectStep::tryFrom($review->step_no->value + 1);

        $tabs = Review::query()
            ->where('project_id', $project->id)
            ->where('step_no', $review->step_no->value)
            ->where('kind', ReviewKind::Document)
            ->orderBy('id')
            ->get()
            ->groupBy('title')
            ->map(fn ($group) => $group->firstWhere('id', $review->id) ?? $group->last())
            ->values();

        return view('customer.reviews.document', [
            'project' => $project,
            'review' => $review,
            'pages' => $review->pages->values(),
            'counts' => $counts,
            'tabs' => $tabs,
            'versions' => $this->versions($review),
            'previous' => $this->previous($review),
            'next' => $next,
            'signUrl' => $review->signature_path ? Storage::disk('public')->url($review->signature_path) : null,
            'canSign' => $this->decisions->requiresSignature($review),
            'open' => $this->decisions->isOpen($review),
            'config' => $this->workspaceConfig($project, $review, $comments),
        ]);
    }

    private function design(Project $project, Review $review): View
    {
        $comments = $this->presenter->comments($review);

        return view('customer.reviews.design', [
            'project' => $project,
            'review' => $review,
            'versions' => $this->versions($review),
            'previous' => $this->previous($review),
            'open' => $this->decisions->isOpen($review),
            'config' => $this->workspaceConfig($project, $review, $comments),
        ]);
    }

    private function final(Project $project, Review $review): View
    {
        $sources = collect([
            ['key' => 'staging', 'label' => 'staging', 'url' => $project->staging_url, 'date' => $review->created_at?->format('m.d')],
            ['key' => 'live', 'label' => 'live', 'url' => $project->site_url, 'date' => null],
        ])->filter(fn ($source) => filled($source['url']))
            ->map(fn ($source) => $source + ['host' => parse_url($source['url'], PHP_URL_HOST) ?: $source['url']])
            ->values();

        $images = $this->presenter->pages($review);
        $state = $this->presenter->finalState($review);

        return view('customer.reviews.final', [
            'project' => $project,
            'review' => $review,
            'sources' => $sources,
            'fallbackImage' => $images[0]['image'] ?? null,
            'devices' => DeviceType::cases(),
            'open' => $this->decisions->isOpen($review),
            'config' => [
                'open' => $this->decisions->isOpen($review),
                'items' => $this->presenter->checklist($review),
                'issues' => $this->presenter->issues($review),
                'canApprove' => $state['can_approve'],
                'blocker' => $state['blocker'],
                'sources' => $sources->all(),
                'urls' => [
                    'checklist' => route('customer.reviews.checklist.update', [$project, $review, '__ID__']),
                    'issues' => route('customer.reviews.issues.store', [$project, $review]),
                    'decision' => route('customer.reviews.decision', [$project, $review]),
                ],
                'redirect' => route('customer.reviews.show', [$project, $review]),
            ],
        ]);
    }

    /** @param  list<array<string, mixed>>  $comments */
    private function workspaceConfig(Project $project, Review $review, array $comments): array
    {
        return [
            'kind' => $review->kind->value,
            'open' => $this->decisions->isOpen($review),
            'pages' => $this->presenter->pages($review),
            'comments' => $comments,
            'overall' => $review->overall_comment,
            'urls' => [
                'store' => route('customer.reviews.comments.store', [$project, $review]),
                'item' => route('customer.reviews.comments.update', [$project, $review, '__ID__']),
                'decision' => route('customer.reviews.decision', [$project, $review]),
                'signature' => route('customer.reviews.signature', [$project, $review]),
            ],
            'redirect' => route('customer.reviews.show', [$project, $review]),
        ];
    }

    /** 같은 제목의 확인 요청(버전 선택) */
    private function versions(Review $review)
    {
        return Review::query()
            ->where('project_id', $review->project_id)
            ->where('kind', $review->kind)
            ->where('title', $review->title)
            ->orderBy('id')
            ->get();
    }

    /** 바로 앞 버전 ('v1과 비교') */
    private function previous(Review $review): ?Review
    {
        return Review::query()
            ->where('project_id', $review->project_id)
            ->where('kind', $review->kind)
            ->where('title', $review->title)
            ->where('id', '<', $review->id)
            ->orderByDesc('id')
            ->first();
    }
}
