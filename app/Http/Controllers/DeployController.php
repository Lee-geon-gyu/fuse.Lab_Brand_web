<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

/**
 * 배포 직후 GitHub Actions 가 호출하는 마무리 작업 (호스팅에 SSH·크론이 없으므로 HTTP 로 실행)
 * 헤더 X-Deploy-Token 이 DEPLOY_TOKEN 과 같을 때만 동작하고, 토큰이 설정되지 않았으면 없는 주소처럼 404
 */
class DeployController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $token = (string) config('app.deploy_token');

        abort_if($token === '' || ! hash_equals($token, (string) $request->header('X-Deploy-Token')), 404);

        $steps = [];
        foreach ($this->commands() as [$command, $options]) {
            $code = Artisan::call($command, $options);
            $steps[] = ['command' => $command, 'exit' => $code, 'output' => trim(Artisan::output())];

            if ($code !== 0) {
                return response()->json(['ok' => false, 'steps' => $steps], 500);
            }
        }

        return response()->json(['ok' => true, 'steps' => $steps]);
    }

    /** @return list<array{0: string, 1: array<string, mixed>}> */
    private function commands(): array
    {
        $commands = [
            // 첫 배포에는 cache 테이블이 없으므로 캐시는 마이그레이션 뒤에 비움
            ['optimize:clear', ['--except' => 'cache']],
            ['migrate', ['--force' => true]],
            ['cache:clear', []],
        ];

        if (! file_exists(public_path('storage'))) {
            $commands[] = ['storage:link', []];
        }

        $commands[] = ['optimize', []];

        return $commands;
    }
}
