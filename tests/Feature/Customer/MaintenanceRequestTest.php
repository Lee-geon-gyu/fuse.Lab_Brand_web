<?php

namespace Tests\Feature\Customer;

use App\Enums\RequestStatus;
use App\Mail\Reviews\CustomerActivity;
use App\Models\MaintenanceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MaintenanceRequestTest extends TestCase
{
    use RefreshDatabase;
    use ReviewFixtures;

    private function supportedProject(User $customer, array $attributes = [])
    {
        return $this->project($customer, $attributes + [
            'maintenance_starts_on' => now()->subDays(10)->toDateString(),
            'maintenance_ends_on' => now()->addDays(20)->toDateString(),
        ]);
    }

    public function test_index_shows_remaining_days_and_requests(): void
    {
        $customer = $this->customer();
        $project = $this->supportedProject($customer);
        $project->maintenanceRequests()->create(['user_id' => $customer->id, 'title' => '메뉴 페이지 배너 문구 교체', 'types' => ['design'], 'page_url' => 'kumu.co.kr/menu', 'body' => '교체', 'status' => RequestStatus::Received]);

        $this->actingAs($customer)->get($this->url($project, 'maintenance'))
            ->assertOk()
            ->assertSee('D-20')
            ->assertSee('메뉴 페이지 배너 문구 교체')
            ->assertSee('디자인 수정');
    }

    public function test_ended_support_period_shows_notice_and_rejects_requests(): void
    {
        $customer = $this->customer();
        $project = $this->supportedProject($customer, ['maintenance_starts_on' => now()->subDays(40)->toDateString(), 'maintenance_ends_on' => now()->subDays(10)->toDateString()]);

        $this->actingAs($customer)->get($this->url($project, 'maintenance'))->assertOk()->assertSee('무상 지원 기간이 끝났습니다.')->assertDontSee('요청 보내기');

        $this->actingAs($customer)->post($this->url($project, 'maintenance'), ['types' => ['bug'], 'page_url' => 'kumu.co.kr', 'body' => '오류'])->assertSessionHasErrors('period');
        $this->assertDatabaseCount('maintenance_requests', 0);
    }

    public function test_request_is_saved_with_attachments_and_manager_is_notified(): void
    {
        Storage::fake('public');
        Mail::fake();
        $manager = User::factory()->admin()->create();
        $customer = $this->customer();
        $project = $this->supportedProject($customer, ['manager_id' => $manager->id]);

        $this->actingAs($customer)->post($this->url($project, 'maintenance'), [
            'types' => ['design', 'content'],
            'page_url' => 'kumu.co.kr/menu',
            'body' => "메뉴 페이지 상단 배너 문구를 바꿔주세요.\n겨울 한정 메뉴로 부탁드립니다.",
            'attachments' => [UploadedFile::fake()->image('banner.png'), UploadedFile::fake()->create('spec.pdf', 200, 'application/pdf')],
        ])->assertRedirect($this->url($project, 'maintenance'))->assertSessionHas('status');

        $request = MaintenanceRequest::query()->firstOrFail();
        $this->assertSame($project->id, $request->project_id);
        $this->assertSame($customer->id, $request->user_id);
        $this->assertSame(['design', 'content'], $request->types);
        $this->assertSame('메뉴 페이지 상단 배너 문구를 바꿔주세요.', $request->title);
        $this->assertSame(RequestStatus::Received, $request->status);
        $this->assertCount(2, $request->attachments);
        foreach ($request->attachments as $attachment) {
            Storage::disk('public')->assertExists($attachment->path);
        }

        Mail::assertSent(CustomerActivity::class, fn (CustomerActivity $mail) => $mail->hasTo($manager->email));
    }

    public function test_validation_rejects_missing_fields_bad_files_and_unknown_types(): void
    {
        Storage::fake('public');
        $customer = $this->customer();
        $project = $this->supportedProject($customer);
        $url = $this->url($project, 'maintenance');

        $this->actingAs($customer)->post($url, ['page_url' => '', 'body' => ''])->assertSessionHasErrors(['types', 'page_url', 'body']);
        $this->actingAs($customer)->post($url, ['types' => ['hack'], 'page_url' => 'a.co.kr', 'body' => '내용'])->assertSessionHasErrors('types.0');
        $this->actingAs($customer)->post($url, ['types' => ['bug'], 'page_url' => 'a.co.kr', 'body' => '내용', 'attachments' => [UploadedFile::fake()->create('run.exe', 10, 'application/octet-stream')]])->assertSessionHasErrors('attachments.0');
        $this->actingAs($customer)->post($url, ['types' => ['bug'], 'page_url' => 'a.co.kr', 'body' => '내용', 'attachments' => [UploadedFile::fake()->create('big.pdf', 10241, 'application/pdf')]])->assertSessionHasErrors('attachments.0');

        $this->assertDatabaseCount('maintenance_requests', 0);
        $this->assertDatabaseCount('attachments', 0);
    }
}
