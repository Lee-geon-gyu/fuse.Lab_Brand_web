<?php

namespace Tests\Feature\Admin;

use App\Enums\ProjectStatus;
use App\Enums\ProjectStep;
use App\Enums\ReviewStatus;
use App\Enums\StepStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

class ProjectManagementTest extends ProjectTestCase
{
    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'customer_email' => 'client@example.com',
            'customer_name' => '김고객',
            'customer_company' => '고객사',
            'manager_id' => $this->admin->id,
            'title' => '브랜드 웹사이트',
            'status' => 'active',
            'kickoff_on' => '2026-12-01',
            'opens_on' => '2027-02-01',
            'estimate_amount' => '12,000,000',
            'estimate_note' => '부가세 별도',
            'staging_url' => 'https://staging.example.com',
            'site_url' => '',
            'maintenance_starts_on' => '',
            'maintenance_ends_on' => '',
        ];
    }

    public function test_non_admins_cannot_reach_or_change_projects(): void
    {
        $customer = User::factory()->create();
        $project = $this->makeProject($customer);

        $this->get(route('admin.projects.index'))->assertRedirect(route('admin.login'));

        $this->actingAs($customer)->get(route('admin.projects.index'))->assertRedirect(route('admin.login'));
        $this->assertGuest('admin');

        $this->actingAs($customer)->postJson(route('admin.projects.store'), $this->payload())->assertForbidden();
        $this->actingAs($customer)->putJson(route('admin.projects.steps.update', $project), ['progress' => 90])->assertForbidden();
        $this->actingAs($customer)->deleteJson(route('admin.projects.destroy', $project))->assertForbidden();

        $this->assertDatabaseCount('projects', 1);
        $this->assertSame(0, $project->fresh()->progress);
    }

    public function test_creating_a_project_makes_seven_steps_for_an_existing_customer(): void
    {
        Notification::fake();
        $customer = User::factory()->create(['email' => 'client@example.com']);

        $response = $this->actingAs($this->admin)->post(route('admin.projects.store'), $this->payload());

        $project = Project::query()->firstOrFail();
        $response->assertRedirect(route('admin.projects.show', $project));
        $this->assertSame($customer->id, $project->customer_id);
        $this->assertSame(12000000, (int) $project->estimate_amount);
        $this->assertSame(ProjectStep::Contract, $project->current_step);

        $steps = $project->steps()->get();
        $this->assertCount(7, $steps);
        $this->assertSame(range(1, 7), $steps->map(fn ($s) => $s->step_no->value)->all());
        $this->assertSame(StepStatus::Current, $steps->first()->status);
        $this->assertTrue($steps->skip(1)->every(fn ($s) => $s->status === StepStatus::Upcoming));

        $this->assertDatabaseCount('users', 2);
        Notification::assertNothingSent();
    }

    public function test_unknown_email_creates_a_customer_and_sends_an_invite(): void
    {
        Notification::fake();

        $this->actingAs($this->admin)->post(route('admin.projects.store'), $this->payload())->assertSessionHasNoErrors();

        $customer = User::query()->where('email', 'client@example.com')->firstOrFail();
        $this->assertSame('customer', $customer->role->value);
        $this->assertSame('김고객', $customer->name);
        $this->assertSame('고객사', $customer->company);
        $this->assertTrue($customer->isActive());
        $this->assertSame($customer->id, Project::query()->firstOrFail()->customer_id);
        Notification::assertSentTo($customer, ResetPassword::class);
    }

    public function test_new_customer_needs_a_name_and_admin_emails_are_rejected(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.projects.store'), $this->payload(['customer_name' => '']))
            ->assertSessionHasErrors('customer_name');

        $this->actingAs($this->admin)
            ->post(route('admin.projects.store'), $this->payload(['customer_email' => $this->admin->email]))
            ->assertSessionHasErrors('customer_email');

        $this->assertDatabaseCount('projects', 0);
    }

    public function test_project_can_be_updated_and_deleted(): void
    {
        $project = $this->makeProject();
        $customer = $project->customer;

        $this->actingAs($this->admin)
            ->put(route('admin.projects.update', $project), $this->payload(['customer_email' => $customer->email, 'title' => '새 이름', 'status' => 'paused']))
            ->assertRedirect(route('admin.projects.show', $project));

        $project->refresh();
        $this->assertSame('새 이름', $project->title);
        $this->assertSame(ProjectStatus::Paused, $project->status);

        $this->actingAs($this->admin)->delete(route('admin.projects.destroy', $project))->assertRedirect(route('admin.projects.index'));
        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
        $this->assertDatabaseCount('project_steps', 0);
    }

    public function test_steps_update_sets_current_step_statuses_and_progress(): void
    {
        $project = $this->makeProject();

        $steps = [];
        foreach (ProjectStep::cases() as $step) {
            $steps[$step->value] = ['status' => 'upcoming', 'starts_on' => '', 'ends_on' => '', 'completed_on' => ''];
        }
        $steps[1] = ['status' => 'done', 'starts_on' => '2026-12-01', 'ends_on' => '2026-12-05', 'completed_on' => '2026-12-04'];
        $steps[2] = ['status' => 'done', 'starts_on' => '', 'ends_on' => '', 'completed_on' => ''];
        // 현재 단계가 아닌데 '진행 중'으로 보낸 행은 맞춰 줌
        $steps[3] = ['status' => 'current', 'starts_on' => '2026-12-06', 'ends_on' => '2026-12-20', 'completed_on' => ''];
        $steps[4] = ['status' => 'current', 'starts_on' => '', 'ends_on' => '', 'completed_on' => ''];

        $this->actingAs($this->admin)
            ->put(route('admin.projects.steps.update', $project), ['current_step' => 4, 'progress' => 55, 'steps' => $steps])
            ->assertRedirect(route('admin.projects.show', [$project, 'tab' => 'steps']));

        $project->refresh();
        $this->assertSame(ProjectStep::Design, $project->current_step);
        $this->assertSame(55, $project->progress);

        $byNo = $project->steps()->get()->keyBy(fn ($s) => $s->step_no->value);
        $this->assertSame(StepStatus::Done, $byNo[1]->status);
        $this->assertSame('2026-12-04', $byNo[1]->completed_on->toDateString());
        $this->assertSame(StepStatus::Done, $byNo[2]->status);
        $this->assertSame(today()->toDateString(), $byNo[2]->completed_on->toDateString());
        $this->assertSame(StepStatus::Done, $byNo[3]->status);
        $this->assertSame(StepStatus::Current, $byNo[4]->status);
        $this->assertSame(StepStatus::Upcoming, $byNo[5]->status);
        $this->assertSame('2026-12-06', $byNo[3]->starts_on->toDateString());
    }

    public function test_steps_update_validates_input(): void
    {
        $project = $this->makeProject();

        $this->actingAs($this->admin)
            ->put(route('admin.projects.steps.update', $project), ['current_step' => 9, 'progress' => 120, 'steps' => []])
            ->assertSessionHasErrors(['current_step', 'progress']);
    }

    public function test_index_lists_projects_with_search_status_filter_and_pending_response_count(): void
    {
        $alpha = $this->makeProject(User::factory()->create(['name' => '알파고객']), ['title' => '알파 사이트']);
        $beta = $this->makeProject(User::factory()->create(['name' => '베타고객']), ['title' => '베타 앱', 'status' => 'done']);
        $alpha->reviews()->create(['step_no' => 2, 'kind' => 'document', 'title' => '기획서', 'status' => ReviewStatus::Pending]);
        $alpha->reviews()->create(['step_no' => 2, 'kind' => 'document', 'title' => '기획서 v0', 'status' => ReviewStatus::Approved]);

        $this->actingAs($this->admin)->get(route('admin.projects.index'))
            ->assertOk()->assertSeeInOrder(['베타 앱', '알파 사이트'])->assertSee('1건');

        $this->actingAs($this->admin)->get(route('admin.projects.index', ['status' => 'done']))
            ->assertSee('베타 앱')->assertDontSee('알파 사이트');

        $this->actingAs($this->admin)->get(route('admin.projects.index', ['q' => '알파고객']))
            ->assertSee('알파 사이트')->assertDontSee('베타 앱');
    }

    public function test_show_renders_every_tab(): void
    {
        $project = $this->makeProject();

        foreach (['steps', 'updates', 'files', 'payments', 'reviews', 'issues', 'maintenance', 'unknown'] as $tab) {
            $this->actingAs($this->admin)->get(route('admin.projects.show', [$project, 'tab' => $tab]))->assertOk();
        }
    }
}
