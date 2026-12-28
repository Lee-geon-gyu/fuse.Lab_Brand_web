<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Admin\ProjectFileController;
use App\Http\Controllers\Controller;
use App\Models\ProjectFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/** 산출물 내려받기: 본인 프로젝트의 파일만 (아니면 404). 외부 링크 산출물은 그 주소로 이동 */
class PortalFileController extends Controller
{
    public function __invoke(Request $request, ProjectFile $file): Response
    {
        $project = $file->project()->firstOrFail();

        abort_unless($request->user()->can('view', $project), 404);

        if (! $file->path) {
            abort_if(blank($file->url), 404);

            return redirect()->away($file->url);
        }

        $disk = Storage::disk(ProjectFileController::DISK);
        abort_unless($disk->exists($file->path), 404);

        $extension = pathinfo($file->path, PATHINFO_EXTENSION);

        $name = str_replace(['/', '\\'], '-', $file->title);
        // 제목에 이미 확장자가 있으면 덧붙이지 않음
        if ($extension && ! Str::endsWith(Str::lower($name), '.'.Str::lower($extension))) {
            $name .= ".{$extension}";
        }

        return $disk->download($file->path, $name);
    }
}
