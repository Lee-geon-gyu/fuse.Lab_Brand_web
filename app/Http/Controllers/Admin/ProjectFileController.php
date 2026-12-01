<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProjectFileRequest;
use App\Models\Project;
use App\Models\ProjectFile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * 산출물. 업로드 파일은 public 이 아닌 local 디스크(storage/app/private)의 projects/{id}/ 에 저장하고
 * project_files.path 에 그 디스크 기준 경로를 넣음. 고객 다운로드는 customer.files.download 가 처리
 */
class ProjectFileController extends Controller
{
    public const DISK = 'local';

    public function store(ProjectFileRequest $request, Project $project): RedirectResponse
    {
        $data = $request->validated();
        $upload = $request->file('file');

        $project->files()->create([
            'step_no' => $data['step_no'] ?? null,
            'title' => $data['title'],
            'kind' => $data['kind'] ?? ($upload ? Str::upper($upload->getClientOriginalExtension() ?: 'FILE') : 'LINK'),
            'path' => $upload?->store("projects/{$project->id}", self::DISK),
            'url' => $upload ? null : $data['url'],
            'size' => $upload?->getSize() ?? 0,
        ]);

        return $this->back($project, '산출물을 추가했습니다.');
    }

    /** 관리자 확인용 내려받기 (외부 링크는 그 주소로 이동) */
    public function download(Project $project, ProjectFile $file): Response
    {
        if (! $file->path) {
            return redirect()->away($file->url);
        }

        abort_unless(Storage::disk(self::DISK)->exists($file->path), 404);

        $extension = pathinfo($file->path, PATHINFO_EXTENSION);

        return Storage::disk(self::DISK)->download($file->path, $extension ? "{$file->title}.{$extension}" : $file->title);
    }

    public function destroy(Project $project, ProjectFile $file): RedirectResponse
    {
        if ($file->path) {
            Storage::disk(self::DISK)->delete($file->path);
        }
        $file->delete();

        return $this->back($project, '산출물을 삭제했습니다.');
    }

    private function back(Project $project, string $message): RedirectResponse
    {
        return redirect()->route('admin.projects.show', [$project, 'tab' => 'files'])->with('status', $message);
    }
}
