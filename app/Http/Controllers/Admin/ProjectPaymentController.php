<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProjectPaymentRequest;
use App\Models\Project;
use App\Models\ProjectPayment;
use Illuminate\Http\RedirectResponse;

class ProjectPaymentController extends Controller
{
    public function store(ProjectPaymentRequest $request, Project $project): RedirectResponse
    {
        $data = $this->normalized($request->validated());
        $data['sort_order'] = (int) $project->payments()->max('sort_order') + 1;

        $project->payments()->create($data);

        return $this->back($project, '결제 내역을 추가했습니다.');
    }

    public function update(ProjectPaymentRequest $request, Project $project, ProjectPayment $payment): RedirectResponse
    {
        $payment->update($this->normalized($request->validated()));

        return $this->back($project, '결제 내역을 저장했습니다.');
    }

    public function destroy(Project $project, ProjectPayment $payment): RedirectResponse
    {
        $payment->delete();

        return $this->back($project, '결제 내역을 삭제했습니다.');
    }

    /** 결제 완료는 결제일(기본 오늘), 대기는 결제일 없음 */
    private function normalized(array $data): array
    {
        $data['paid_on'] = $data['status'] === PaymentStatus::Paid->value ? ($data['paid_on'] ?? today()) : null;

        return $data;
    }

    private function back(Project $project, string $message): RedirectResponse
    {
        return redirect()->route('admin.projects.show', [$project, 'tab' => 'payments'])->with('status', $message);
    }
}
