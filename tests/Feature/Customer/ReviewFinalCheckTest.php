<?php

namespace Tests\Feature\Customer;

use App\Enums\ReviewKind;
use App\Enums\ReviewStatus;
use App\Mail\Reviews\CustomerActivity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ReviewFinalCheckTest extends TestCase
{
    use RefreshDatabase;
    use ReviewFixtures;

    public function test_checklist_toggle_is_saved_and_counts_follow(): void
    {
        $customer = $this->customer();
        $project = $this->project($customer);
        $review = $this->review($project, ReviewKind::Final);
        $first = $review->checklistItems()->create(['label' => '모바일 화면', 'sort_order' => 0]);
        $review->checklistItems()->create(['label' => '문구 · 오탈자', 'sort_order' => 1]);
        $url = $this->url($project, "reviews/{$review->id}/checklist/{$first->id}");

        $this->actingAs($customer)->patchJson($url, ['checked' => true])
            ->assertOk()
            ->assertJsonPath('items.0.checked', true)
            ->assertJsonPath('items.1.checked', false)
            ->assertJsonPath('can_approve', false);
        $this->assertNotNull($first->fresh()->checked_at);

        $this->actingAs($customer)->patchJson($url, ['checked' => false])->assertOk()->assertJsonPath('items.0.checked', false);
        $this->assertNull($first->fresh()->checked_at);

        $this->actingAs($customer)->patchJson($url, [])->assertJsonValidationErrors('checked');
    }

    public function test_final_approval_needs_all_items_checked_and_no_open_issue(): void
    {
        Mail::fake();
        $customer = $this->customer();
        $project = $this->project($customer);
        $review = $this->review($project, ReviewKind::Final);
        $a = $review->checklistItems()->create(['label' => '모바일 화면', 'sort_order' => 0]);
        $b = $review->checklistItems()->create(['label' => '문구 · 오탈자', 'sort_order' => 1]);
        $decision = $this->url($project, "reviews/{$review->id}/decision");

        // 체크리스트가 남음
        $a->update(['checked_at' => now()]);
        $this->actingAs($customer)->postJson($decision, ['action' => 'approve'])->assertStatus(409);
        $this->assertSame(ReviewStatus::Pending, $review->fresh()->status);

        // 모두 확인했지만 처리되지 않은 오류가 있음
        $b->update(['checked_at' => now()]);
        $issue = $project->issueReports()->create(['review_id' => $review->id, 'user_id' => $customer->id, 'title' => '메뉴 오류', 'device' => 'mobile', 'status' => 'in_progress']);
        $this->actingAs($customer)->postJson($decision, ['action' => 'approve'])->assertStatus(409);
        $this->assertSame(ReviewStatus::Pending, $review->fresh()->status);

        // 오류가 처리되면 승인
        $issue->update(['status' => 'done']);
        $this->actingAs($customer)->postJson($decision, ['action' => 'approve'])->assertOk()->assertJsonPath('status', 'approved');
        $this->assertSame(ReviewStatus::Approved, $review->fresh()->status);
        $this->assertNotNull($review->fresh()->decided_at);
    }

    public function test_final_review_has_no_request_changes_and_is_read_only_after_approval(): void
    {
        $customer = $this->customer();
        $project = $this->project($customer);
        $review = $this->review($project, ReviewKind::Final);
        $item = $review->checklistItems()->create(['label' => '모바일 화면', 'sort_order' => 0]);

        $this->actingAs($customer)->postJson($this->url($project, "reviews/{$review->id}/decision"), ['action' => 'request_changes', 'overall_comment' => '고쳐주세요'])->assertStatus(409);

        $item->update(['checked_at' => now()]);
        $review->update(['status' => ReviewStatus::Approved]);

        $this->actingAs($customer)->patchJson($this->url($project, "reviews/{$review->id}/checklist/{$item->id}"), ['checked' => false])->assertStatus(409);
        $this->actingAs($customer)->postJson($this->url($project, "reviews/{$review->id}/issues"), ['title' => '뒤늦은 오류', 'device' => 'pc', 'body' => '내용'])->assertStatus(409);
        $this->assertNotNull($item->fresh()->checked_at);
    }

    public function test_issue_report_is_validated_saved_and_notified(): void
    {
        Mail::fake();
        $manager = User::factory()->admin()->create();
        $customer = $this->customer();
        $project = $this->project($customer, ['manager_id' => $manager->id]);
        $review = $this->review($project, ReviewKind::Final);
        $url = $this->url($project, "reviews/{$review->id}/issues");

        $this->actingAs($customer)->postJson($url, ['title' => '', 'device' => 'watch'])->assertJsonValidationErrors(['title', 'device', 'body']);

        $this->actingAs($customer)->postJson($url, [
            'title' => '모바일 메뉴 닫기 버튼이 반응하지 않아요.', 'device' => 'mobile', 'page' => '메인', 'body' => '메뉴를 열면 X 가 눌리지 않습니다.',
        ])->assertCreated()
            ->assertJsonPath('issues.0.meta', '모바일 · 메인')
            ->assertJsonPath('issues.0.status', 'received')
            ->assertJsonPath('can_approve', false);

        $this->assertDatabaseHas('issue_reports', ['project_id' => $project->id, 'review_id' => $review->id, 'user_id' => $customer->id, 'device' => 'mobile']);
        Mail::assertSent(CustomerActivity::class, fn (CustomerActivity $mail) => $mail->hasTo($manager->email));
    }

    public function test_checklist_item_of_another_review_is_not_found(): void
    {
        $customer = $this->customer();
        $project = $this->project($customer);
        $review = $this->review($project, ReviewKind::Final);
        $other = $this->review($project, ReviewKind::Final, ['version' => 'v2']);
        $item = $other->checklistItems()->create(['label' => '다른 요청 항목', 'sort_order' => 0]);

        $this->actingAs($customer)->patchJson($this->url($project, "reviews/{$review->id}/checklist/{$item->id}"), ['checked' => true])->assertNotFound();
        $this->assertNull($item->fresh()->checked_at);
    }
}
