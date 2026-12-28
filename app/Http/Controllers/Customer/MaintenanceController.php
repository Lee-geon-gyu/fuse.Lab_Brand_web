<?php

namespace App\Http\Controllers\Customer;

use App\Enums\MaintenanceType;
use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\MaintenanceStoreRequest;
use App\Models\MaintenanceRequest;
use App\Models\Project;
use App\Services\Reviews\ReviewNotifier;
use App\View\Components\Customer\Subnav;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** D 유지보수: 무상 지원 기간 안내 · 요청 보내기 · 요청 내역 */
class MaintenanceController extends Controller
{
    public function index(Request $request, Project $project): View
    {
        abort_unless($request->user()->can('view', $project), 404);

        Subnav::remember($project);

        $requests = $project->maintenanceRequests()->get()->map(fn (MaintenanceRequest $item) => [
            'date' => $item->created_at?->format('m.d'),
            'title' => $item->title,
            'types' => collect($item->types)->map(fn ($type) => MaintenanceType::tryFrom($type)?->label())->filter()->implode(' · '),
            'status' => $item->status,
        ]);

        return view('customer.maintenance.index', [
            'project' => $project,
            'requests' => $requests,
            'types' => MaintenanceType::cases(),
            'period' => $this->period($project),
        ]);
    }

    public function store(MaintenanceStoreRequest $request, Project $project, ReviewNotifier $notifier): RedirectResponse
    {
        if ($this->period($project)['ended']) {
            return back()->withInput()->withErrors(['period' => '무상 지원 기간이 끝나 요청을 받을 수 없습니다. 담당자에게 문의해 주세요.']);
        }

        $data = $request->validated();
        $firstLine = trim(Str::before(trim($data['body']), "\n"));

        $item = $project->maintenanceRequests()->create([
            'user_id' => $request->user()->id,
            'title' => Str::limit($firstLine, 60),
            'types' => array_values(array_unique($data['types'])),
            'page_url' => $data['page_url'],
            'body' => $data['body'],
            'status' => RequestStatus::Received,
        ]);

        foreach ($request->file('attachments', []) as $file) {
            $item->attachments()->create([
                'user_id' => $request->user()->id,
                'disk' => 'public',
                'path' => $file->store("maintenance/{$project->id}", 'public'),
                'original_name' => $file->getClientOriginalName(),
                'mime' => $file->getClientMimeType(),
                'size' => $file->getSize(),
            ]);
        }

        $notifier->notify(
            $project,
            "{$project->title} — 유지보수 요청",
            "{$request->user()->name} 고객이 유지보수를 요청했습니다.",
            [
                '유형' => collect($item->types)->map(fn ($type) => MaintenanceType::from($type)->label())->implode(' · '),
                '페이지' => $item->page_url,
                '첨부' => $item->attachments()->count().'개',
            ],
            [$item->body],
        );

        return redirect()->route('customer.maintenance.index', $project)->with('status', '요청을 접수했습니다. 담당자가 처리 일정을 안내해 드릴게요.');
    }

    /**
     * 무상 지원 기간 안내값. 남은 기간은 오늘(시작 전이면 시작일)부터 종료일까지의 일수
     *
     * @return array{starts: ?Carbon, ends: ?Carbon, ended: bool, before: bool, days: ?int}
     */
    private function period(Project $project): array
    {
        $starts = $project->maintenance_starts_on;
        $ends = $project->maintenance_ends_on;
        $today = now()->startOfDay();

        return [
            'starts' => $starts,
            'ends' => $ends,
            'ended' => $ends !== null && $today->gt($ends),
            'before' => $starts !== null && $today->lt($starts),
            'days' => $ends === null ? null : (int) max(0, ($starts && $today->lt($starts) ? $starts : $today)->diffInDays($ends, false)),
        ];
    }
}
