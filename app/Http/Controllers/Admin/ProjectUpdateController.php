<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProjectUpdateStoreRequest;
use App\Models\Project;
use App\Models\ProjectUpdate;
use Illuminate\Http\RedirectResponse;

class ProjectUpdateController extends Controller
{
    public function store(ProjectUpdateStoreRequest $request, Project $project): RedirectResponse
    {
        $project->updates()->create($request->validated());

        return $this->back($project, '업데이트를 추가했습니다.');
    }

    public function destroy(Project $project, ProjectUpdate $update): RedirectResponse
    {
        $update->delete();

        return $this->back($project, '업데이트를 삭제했습니다.');
    }

    private function back(Project $project, string $message): RedirectResponse
    {
        return redirect()->route('admin.projects.show', [$project, 'tab' => 'updates'])->with('status', $message);
    }
}
