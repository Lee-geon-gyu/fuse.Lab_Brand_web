<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CommentStatus;
use App\Enums\ProjectStep;
use App\Enums\ReviewKind;
use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReviewRequest;
use App\Mail\ReviewRequested;
use App\Models\Project;
use App\Models\Review;
use App\Models\User;
use App\Services\ReviewContentSync;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** 고객 확인 요청(문서 확인·화면 리뷰·최종 검수) 만들기·편집, 고객 응답 확인 */
class ReviewController extends Controller
{
    public function create(Project $project): View
    {
        return view('admin.projects.reviews.form', [
            'project' => $project->load('customer'),
            'review' => new Review([
                'step_no' => $project->current_step,
                'kind' => ($project->current_step->reviewKind() ?? ReviewKind::Document)->value,
                'version' => 'v1',
            ]),
        ]);
    }

    public function store(ReviewRequest $request, Project $project, ReviewContentSync $content): RedirectResponse
    {
        $data = $request->validated();

        $review = DB::transaction(function () use ($data, $project, $content) {
            $review = $project->reviews()->create([
                'step_no' => ProjectStep::from((int) $data['step_no']),
                'kind' => $data['kind'],
                'title' => $data['title'],
                'version' => $data['version'],
                'due_on' => $data['due_on'] ?? null,
                'status' => ReviewStatus::Pending,
            ]);
            $content->sync($review, $data['pages'] ?? [], $data['checklist'] ?? []);

            return $review;
        });

        $this->notify($review);

        return redirect()
            ->route('admin.projects.reviews.edit', [$project, $review])
            ->with('status', '확인 요청을 만들었습니다.');
    }

    public function edit(Project $project, Review $review): View
    {
        $review->load([
            'checklistItems',
            'comments' => fn ($comments) => $comments->where('status', '!=', CommentStatus::Draft)->with(['user:id,name', 'page:id,title']),
        ]);
        $decider = $review->decided_by ? User::query()->find($review->decided_by, ['id', 'name']) : null;

        return view('admin.projects.reviews.form', [
            'project' => $project->load('customer'),
            'review' => $review,
            'decider' => $decider,
            'hasSignature' => $review->signature_path && $this->signatureDisk($review) !== null,
        ]);
    }

    public function update(ReviewRequest $request, Project $project, Review $review, ReviewContentSync $content): RedirectResponse
    {
        $data = $request->validated();
        $reopen = (bool) ($data['reopen'] ?? false);

        DB::transaction(function () use ($data, $review, $content, $reopen) {
            $review->fill([
                'step_no' => ProjectStep::from((int) $data['step_no']),
                'title' => $data['title'],
                'version' => $data['version'],
                'due_on' => $data['due_on'] ?? null,
            ]);

            if ($reopen) {
                $review->fill(['status' => ReviewStatus::Pending, 'decided_at' => null, 'decided_by' => null]);
            }

            $review->save();
            $content->sync($review, $data['pages'] ?? [], $data['checklist'] ?? []);
        });

        if ($reopen) {
            $this->notify($review);
        }

        return redirect()
            ->route('admin.projects.reviews.edit', [$project, $review])
            ->with('status', $reopen ? '저장하고 고객에게 다시 확인을 요청했습니다.' : '확인 요청을 저장했습니다.');
    }

    public function destroy(Project $project, Review $review, ReviewContentSync $content): RedirectResponse
    {
        $content->deleteFiles($review);
        if ($disk = $this->signatureDisk($review)) {
            Storage::disk($disk)->delete($review->signature_path);
        }

        $review->delete();

        return redirect()->route('admin.projects.show', [$project, 'tab' => 'reviews'])->with('status', '확인 요청을 삭제했습니다.');
    }

    /** 고객이 남긴 서명 이미지 */
    public function signature(Project $project, Review $review): Response
    {
        $disk = $this->signatureDisk($review);
        abort_if($disk === null, 404);

        return Storage::disk($disk)->response($review->signature_path);
    }

    /** 서명 파일이 있는 디스크 (비공개 local 우선, 없으면 public) */
    private function signatureDisk(Review $review): ?string
    {
        if (! $review->signature_path) {
            return null;
        }

        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($review->signature_path)) {
                return $disk;
            }
        }

        return null;
    }

    /** 고객이 이메일 알림을 켜 둔 경우에만, 응답 뒤에 메일 발송 */
    private function notify(Review $review): void
    {
        $review->load('project.customer');
        $customer = $review->project->customer;

        if ($customer->notify_email) {
            defer(fn () => Mail::to($customer)->send(new ReviewRequested($review)));
        }
    }
}
