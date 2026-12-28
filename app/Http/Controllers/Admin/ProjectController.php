<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CommentStatus;
use App\Enums\ProjectStatus;
use App\Enums\ProjectStep;
use App\Enums\RequestStatus;
use App\Enums\ReviewStatus;
use App\Enums\StepStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Admin\Concerns\RemembersList;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProjectRequest;
use App\Models\Project;
use App\Models\User;
use App\Services\ProjectCustomerInvite;
use App\Services\ReviewContentSync;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProjectController extends Controller
{
    use RemembersList;

    public const TABS = [
        'steps' => '단계',
        'updates' => '업데이트',
        'files' => '산출물',
        'payments' => '결제',
        'reviews' => '확인 요청',
        'issues' => '오류 신고',
        'maintenance' => '유지보수 요청',
    ];

    public function index(Request $request): View|RedirectResponse
    {
        $status = ProjectStatus::tryFrom((string) $request->query('status'));
        $q = trim((string) $request->query('q'));

        $projects = Project::query()
            ->with('customer:id,name,email,company')
            ->withCount(['reviews as pending_reviews_count' => fn ($reviews) => $reviews->where('status', ReviewStatus::Pending)])
            ->when($status, fn ($query) => $query->where('status', $status->value))
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $query->where(fn ($w) => $w
                    ->where('title', 'like', $like)
                    ->orWhereHas('customer', fn ($c) => $c
                        ->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('company', 'like', $like)));
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        // 마지막 페이지의 마지막 항목을 지우면 앞 페이지로 (안내 문구는 유지)
        if ($projects->isEmpty() && $projects->currentPage() > 1) {
            $request->session()->reflash();

            return redirect($projects->url($projects->lastPage()));
        }

        $this->rememberList($request, 'admin.projects.index');

        $counts = Project::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.projects.index', [
            'projects' => $projects,
            'status' => $status,
            'q' => $q,
            'counts' => $counts,
        ]);
    }

    public function create(): View
    {
        return view('admin.projects.form', [
            'project' => new Project([
                'status' => ProjectStatus::Active->value,
                'manager_id' => auth()->id(),
                'estimate_amount' => 0,
            ]),
            ...$this->formOptions(),
            'listUrl' => $this->listUrl('admin.projects.index'),
        ]);
    }

    public function store(ProjectRequest $request, ProjectCustomerInvite $customers): RedirectResponse
    {
        $data = $request->validated();

        [$project, $invite] = DB::transaction(function () use ($data, $customers) {
            [$customer, $created] = $customers->resolve($data['customer_email'], $data['customer_name'] ?? null, $data['customer_company'] ?? null);

            $project = Project::query()->create($this->attributes($data) + ['customer_id' => $customer->id]);

            foreach (ProjectStep::cases() as $step) {
                $project->steps()->create([
                    'step_no' => $step,
                    'status' => $step === ProjectStep::Contract ? StepStatus::Current : StepStatus::Upcoming,
                ]);
            }

            return [$project, $created ? $customer : null];
        });

        if ($invite) {
            $customers->invite($invite);
        }

        return redirect()
            ->route('admin.projects.show', $project)
            ->with('status', $invite ? '프로젝트를 만들고 고객 계정을 생성해 초대 메일을 보냈습니다.' : '프로젝트를 만들었습니다.');
    }

    public function show(Request $request, Project $project): View
    {
        $tab = array_key_exists((string) $request->query('tab'), self::TABS) ? $request->query('tab') : 'steps';

        $project->load(['customer', 'manager', 'steps'])->loadCount([
            'reviews as pending_reviews_count' => fn ($reviews) => $reviews->where('status', ReviewStatus::Pending),
            'issueReports as open_issues_count' => fn ($issues) => $issues->where('status', '!=', RequestStatus::Done),
            'maintenanceRequests as open_maintenance_count' => fn ($requests) => $requests->where('status', '!=', RequestStatus::Done),
        ]);

        $tabData = match ($tab) {
            'updates' => ['updates' => $project->updates()->get()],
            'files' => ['files' => $project->files()->get()],
            'payments' => ['payments' => $project->payments()->get()],
            'reviews' => ['reviews' => $project->reviews()
                ->withCount(['comments as open_comments_count' => fn ($c) => $c->where('status', CommentStatus::Sent)])
                ->latest('id')->get()],
            'issues' => ['issues' => $project->issueReports()->get()],
            'maintenance' => ['requests' => $project->maintenanceRequests()->with('attachments')->get()],
            default => [],
        };

        return view('admin.projects.show', ['project' => $project, 'tab' => $tab, 'tabs' => self::TABS, 'listUrl' => $this->listUrl('admin.projects.index')] + $tabData);
    }

    public function edit(Project $project): View
    {
        return view('admin.projects.form', ['project' => $project->load('customer'), ...$this->formOptions(), 'listUrl' => $this->listUrl('admin.projects.index')]);
    }

    public function update(ProjectRequest $request, Project $project, ProjectCustomerInvite $customers): RedirectResponse
    {
        $data = $request->validated();

        [$invite] = DB::transaction(function () use ($data, $customers, $project) {
            [$customer, $created] = $customers->resolve($data['customer_email'], $data['customer_name'] ?? null, $data['customer_company'] ?? null);
            $project->update($this->attributes($data) + ['customer_id' => $customer->id]);

            return [$created ? $customer : null];
        });

        if ($invite) {
            $customers->invite($invite);
        }

        return redirect()->route('admin.projects.show', $project)->with('status', '프로젝트를 저장했습니다.');
    }

    public function destroy(Project $project, ReviewContentSync $reviewFiles): RedirectResponse
    {
        Storage::disk('local')->delete($project->files()->whereNotNull('path')->pluck('path')->all());
        $project->reviews()->get()->each(fn ($review) => $reviewFiles->deleteFiles($review));

        $project->delete();

        return redirect($this->listUrl('admin.projects.index'))->with('status', '프로젝트를 삭제했습니다.');
    }

    /** 폼 검증 값에서 프로젝트 컬럼만 */
    private function attributes(array $data): array
    {
        return [
            'manager_id' => $data['manager_id'] ?? null,
            'title' => $data['title'],
            'status' => $data['status'],
            'kickoff_on' => $data['kickoff_on'] ?? null,
            'opens_on' => $data['opens_on'] ?? null,
            'estimate_amount' => $data['estimate_amount'] ?? 0,
            'estimate_note' => $data['estimate_note'] ?? null,
            'staging_url' => $data['staging_url'] ?? null,
            'site_url' => $data['site_url'] ?? null,
            'maintenance_starts_on' => $data['maintenance_starts_on'] ?? null,
            'maintenance_ends_on' => $data['maintenance_ends_on'] ?? null,
        ];
    }

    private function formOptions(): array
    {
        return [
            'customers' => User::query()->where('role', UserRole::Customer)->orderBy('name')->get(['id', 'name', 'email', 'company']),
            'managers' => User::query()->where('role', UserRole::Admin)->orderBy('name')->get(['id', 'name']),
        ];
    }
}
