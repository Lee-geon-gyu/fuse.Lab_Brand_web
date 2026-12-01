<?php

namespace Tests\Feature\Admin;

use App\Enums\ProjectStep;
use App\Enums\StepStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** 관리자 프로젝트 관리 테스트 공통: 관리자 로그인, 프로젝트(단계 7개 포함) 만들기 */
abstract class ProjectTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    protected function makeProject(?User $customer = null, array $attributes = []): Project
    {
        $project = Project::query()->create($attributes + [
            'customer_id' => ($customer ?? User::factory()->create())->id,
            'manager_id' => $this->admin->id,
            'title' => '테스트 프로젝트',
        ]);

        foreach (ProjectStep::cases() as $step) {
            $project->steps()->create([
                'step_no' => $step,
                'status' => $step === ProjectStep::Contract ? StepStatus::Current : StepStatus::Upcoming,
            ]);
        }

        return $project;
    }
}
