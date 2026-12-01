<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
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
