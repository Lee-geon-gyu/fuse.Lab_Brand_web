<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProjectStep;
use App\Enums\StepStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProjectStepsRequest;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class ProjectStepController extends Controller
{
    /** 단계별 상태·일정과 현재 단계·진행률을 한 번에 저장 */
    public function update(ProjectStepsRequest $request, Project $project): RedirectResponse
    {
        $data = $request->validated();
        $current = ProjectStep::from((int) $data['current_step']);

        DB::transaction(function () use ($project, $data, $current) {
            foreach ($project->steps as $step) {
                $row = $data['steps'][$step->step_no->value];
                $status = StepStatus::from($row['status']);

                // 현재 단계만 '진행 중'이 될 수 있음 (완료 처리한 현재 단계는 그대로 둠)
                if ($step->step_no === $current) {
                    $status = $status === StepStatus::Done ? $status : StepStatus::Current;
                } elseif ($status === StepStatus::Current) {
                    $status = $step->step_no->value < $current->value ? StepStatus::Done : StepStatus::Upcoming;
                }

                $step->update([
                    'status' => $status,
                    'starts_on' => $row['starts_on'] ?? null,
                    'ends_on' => $row['ends_on'] ?? null,
                    'completed_on' => $status === StepStatus::Done ? ($row['completed_on'] ?? today()) : null,
                ]);
            }

            $project->update(['current_step' => $current, 'progress' => $data['progress']]);
        });

        return redirect()->route('admin.projects.show', [$project, 'tab' => 'steps'])->with('status', '단계를 저장했습니다.');
    }
}
