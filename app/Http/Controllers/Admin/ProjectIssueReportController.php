<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProjectRequestStatusRequest;
use App\Models\IssueReport;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;

class ProjectIssueReportController extends Controller
{
    public function update(ProjectRequestStatusRequest $request, Project $project, IssueReport $issueReport): RedirectResponse
    {
        $issueReport->update($request->validated());

        return redirect()->route('admin.projects.show', [$project, 'tab' => 'issues'])->with('status', '오류 신고 상태를 바꿨습니다.');
    }
}
