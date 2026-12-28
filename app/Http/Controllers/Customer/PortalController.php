<?php

namespace App\Http\Controllers\Customer;

use App\Enums\ProjectStep;
use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectFile;
use App\Models\Review;
use App\Models\ReviewPage;
use App\Services\Customer\ProjectPortal;
use App\View\Components\Customer\Subnav;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/** 고객 마이페이지 (/my): 본인 프로젝트의 현황 · 확인 요청 · 업데이트 · 산출물 · 견적 · 계정 */
class PortalController extends Controller
{
    public function index(Request $request, ProjectPortal $portal): View
    {
        $user = $request->user();
        $projects = $user->projects()->orderBy('id')->get();

        if ($request->filled('project')) {
            $project = Project::query()->findOrFail((int) $request->query('project'));
            abort_unless($user->can('view', $project), 404);
        } else {
            $project = $portal->defaultProject($projects);
        }

        $account = $portal->accountSummary($user);

        if (! $project) {
            return view('customer.portal.empty', compact('account'));
        }

        Subnav::remember($project);

        $steps = $project->steps()->get()->keyBy(fn ($row) => $row->step_no->value);
        // 확인 요청이 여러 건이면 현재 단계의 것을 먼저 보여 줌
        $review = $project->reviews()->where('status', ReviewStatus::Pending)->where('step_no', $project->current_step)->latest('id')->first()
            ?? $project->pendingReview();
        $position = $projects->search(fn ($row) => $row->id === $project->id);
        $reviewUrl = $review ? route('customer.reviews.show', [$project, $review]) : '#review';
        $reviews = $project->reviews()->orderByDesc('id')->get();

        return view('customer.portal.index', [
            'project' => $project,
            'account' => $account,
            'total' => $projects->count(),
            'position' => $position === false ? 1 : $position + 1,
            'previousUrl' => $position ? route('customer.home', ['project' => $projects[$position - 1]->id]) : null,
            'nextUrl' => $position !== false && $position < $projects->count() - 1 ? route('customer.home', ['project' => $projects[$position + 1]->id]) : null,
            'statusLine' => $portal->statusLine($project, $steps),
            'schedule' => $portal->schedule($project),
            'phases' => $this->phaseLinks($portal->phases($project, $steps, $review), $project, $reviews),
            'review' => $review,
            'reviewUrl' => $reviewUrl,
            'otherReviews' => $reviews->filter(fn (Review $row) => $row->status === ReviewStatus::Pending && $row->id !== $review?->id)->sortBy('step_no')->values()
                ->map(fn (Review $row) => ['label' => $portal->reviewLabel($row), 'url' => route('customer.reviews.show', [$project, $row])]),
            'due' => $review ? $portal->due($review) : null,
            'actionLead' => $review ? $portal->actionLead($review, $project) : '',
            'reviewLabel' => $review ? $portal->reviewLabel($review) : '',
            'rowLabel' => $review ? $portal->rowLabel($review) : '',
            'particle' => $review ? $portal->josa($portal->reviewLabel($review), '을', '를') : '',
            'pages' => $review ? $this->previews($review->pages()->limit(2)->get()) : collect(),
            'updates' => $project->updates()->limit(8)->get(),
            'files' => $this->files($project),
            'payments' => $portal->payments($project->payments()->get()),
        ]);
    }

    /**
     * 타임라인 칸마다 눌러서 갈 곳을 붙임: 확인 요청이 있는 단계는 그 확인 화면(대기 중인 것 먼저), 유지보수는 요청 화면
     *
     * @param  list<array<string, string>>  $phases
     * @param  Collection<int, Review>  $reviews
     * @return list<array<string, string|null>>
     */
    private function phaseLinks(array $phases, Project $project, Collection $reviews): array
    {
        $byStep = $reviews->groupBy(fn (Review $row) => $row->step_no->value);

        return array_map(function (array $phase) use ($project, $byStep) {
            $no = (int) $phase['no'];
            $target = $byStep->get($no);
            $target = $target?->firstWhere('status', ReviewStatus::Pending) ?? $target?->first();

            $phase['url'] = match (true) {
                $no === ProjectStep::Maintenance->value => route('customer.maintenance.index', $project),
                $target !== null => route('customer.reviews.show', [$project, $target]),
                default => null,
            };

            return $phase;
        }, $phases);
    }

    /** @return Collection<int, array{title: string, image: ?string}> */
    private function previews($pages)
    {
        return $pages->map(fn (ReviewPage $page) => [
            'title' => $page->title,
            'image' => $page->image_path ? Storage::disk('public')->url($page->image_path) : null,
        ]);
    }

    /** @return list<array{title: string, href: string, external: bool, new: bool, meta: string}> */
    private function files(Project $project): array
    {
        return $project->files()->get()->map(fn (ProjectFile $file) => [
            'title' => $file->title,
            'href' => $file->path ? route('customer.files.download', $file) : (string) $file->url,
            'external' => ! $file->path,
            'new' => $file->created_at->isAfter(now()->subDays(14)),
            'meta' => trim(($file->kind ?: ($file->path ? strtoupper(pathinfo($file->path, PATHINFO_EXTENSION)) : 'LINK')).' · '.$file->created_at->format('m.d')),
        ])->all();
    }
}
