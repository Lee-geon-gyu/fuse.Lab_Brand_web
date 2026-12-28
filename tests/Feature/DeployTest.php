<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DeployTest extends TestCase
{
    public function test_endpoint_is_hidden_without_matching_token(): void
    {
        config(['app.deploy_token' => '']);
        $this->postJson('/_deploy/migrate')->assertNotFound();

        config(['app.deploy_token' => 'secret-token']);
        $this->postJson('/_deploy/migrate', [], ['X-Deploy-Token' => 'wrong'])->assertNotFound();
    }

    public function test_endpoint_does_not_need_database_tables(): void
    {
        $middleware = Route::getRoutes()->getByName('deploy.migrate')->gatherMiddleware();

        // web(세션)·throttle(캐시)은 첫 배포에 아직 없는 테이블을 읽음
        $this->assertSame([], $middleware);
    }

    public function test_runs_migrations_with_token_and_stops_on_failure(): void
    {
        config(['app.deploy_token' => 'secret-token']);
        $ran = [];
        Artisan::shouldReceive('call')->andReturnUsing(function (string $command) use (&$ran) {
            $ran[] = $command;

            return $command === 'migrate' ? 1 : 0;
        });
        Artisan::shouldReceive('output')->andReturn('');

        $this->postJson('/_deploy/migrate', [], ['X-Deploy-Token' => 'secret-token'])
            ->assertStatus(500)
            ->assertJsonPath('ok', false);

        $this->assertSame(['optimize:clear', 'migrate'], $ran);
    }
}
