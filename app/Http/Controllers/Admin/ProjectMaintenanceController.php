<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProjectRequestStatusRequest;
use App\Models\Attachment;
use App\Models\MaintenanceRequest;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class ProjectMaintenanceController extends Controller
{
    public function update(ProjectRequestStatusRequest $request, Project $project, MaintenanceRequest $maintenanceRequest): RedirectResponse
    {
        $maintenanceRequest->update($request->validated());

        return redirect()->route('admin.projects.show', [$project, 'tab' => 'maintenance'])->with('status', '유지보수 요청 상태를 바꿨습니다.');
    }

    /** 첨부 보기: 이미지는 화면에, 그 밖의 형식(SVG 포함)은 내려받기로 */
    public function attachment(Project $project, MaintenanceRequest $maintenanceRequest, Attachment $attachment): Response
    {
        $disk = Storage::disk($attachment->disk);
        abort_unless($disk->exists($attachment->path), 404);

        $inline = str_starts_with((string) $attachment->mime, 'image/') && ! str_contains((string) $attachment->mime, 'svg');

        return $inline
            ? $disk->response($attachment->path, $attachment->original_name)
            : $disk->download($attachment->path, $attachment->original_name);
    }
}
