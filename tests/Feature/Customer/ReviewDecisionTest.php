<?php

namespace Tests\Feature\Customer;

use App\Enums\CommentStatus;
use App\Enums\ReviewKind;
use App\Enums\ReviewStatus;
use App\Mail\Reviews\CustomerActivity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReviewDecisionTest extends TestCase
{
    use RefreshDatabase;
    use ReviewFixtures;

    public function test_request_changes_sends_drafts_and_closes_the_review(): void
    {
        Mail::fake();
        $manager = User::factory()->admin()->create();
        $customer = $this->customer();
        $project = $this->project($customer, ['manager_id' => $manager->id]);
        $review = $this->review($project);
        $page = $this->page($review);
        $review->comments()->create(['review_page_id' => $page->id, 'pos_x' => 10, 'pos_y' => 10, 'body' => '첫 의견', 'user_id' => $customer->id]);
        $review->comments()->create(['review_page_id' => $page->id, 'pos_x' => 20, 'pos_y' => 20, 'body' => '둘째 의견', 'user_id' => $customer->id]);

        $this->actingAs($customer)->postJson($this->url($project, "reviews/{$review->id}/decision"), [
            'action' => 'request_changes', 'overall_comment' => '전체적으로 좋습니다.',
        ])->assertOk()->assertJsonPath('status', 'changes_requested');

        $review->refresh();
        $this->assertSame(ReviewStatus::ChangesRequested, $review->status);
        $this->assertSame('전체적으로 좋습니다.', $review->overall_comment);
        $this->assertNotNull($review->decided_at);
        $this->assertSame($customer->id, $review->decided_by);
        $this->assertSame(2, $review->comments()->where('status', CommentStatus::Sent)->count());
        $this->assertSame(0, $review->comments()->where('status', CommentStatus::Draft)->count());

        Mail::assertSent(CustomerActivity::class, fn (CustomerActivity $mail) => $mail->hasTo($manager->email) && in_array('1. 첫 의견', $mail->notes, true));
    }

    public function test_request_changes_without_anything_to_send_is_rejected(): void
    {
        $customer = $this->customer();
        $project = $this->project($customer);
        $review = $this->review($project);

        $this->actingAs($customer)->postJson($this->url($project, "reviews/{$review->id}/decision"), ['action' => 'request_changes'])->assertStatus(422);
        $this->assertSame(ReviewStatus::Pending, $review->fresh()->status);
    }

    public function test_approve_closes_the_review_and_blocks_further_edits(): void
    {
        Mail::fake();
        $customer = $this->customer();
        $project = $this->project($customer);
        $review = $this->review($project);
        $page = $this->page($review);
        $url = $this->url($project, "reviews/{$review->id}/decision");

        $this->actingAs($customer)->postJson($url, ['action' => 'approve'])->assertOk()->assertJsonPath('status', 'approved');
        $this->assertNotNull($review->fresh()->decided_at);

        $this->actingAs($customer)->postJson($url, ['action' => 'request_changes', 'overall_comment' => '뒤늦은 의견'])->assertStatus(409);
        $this->actingAs($customer)->postJson($this->url($project, "reviews/{$review->id}/comments"), [
            'review_page_id' => $page->id, 'pos_x' => 1, 'pos_y' => 1, 'body' => '승인 뒤 의견',
        ])->assertStatus(409);
        $this->assertSame(ReviewStatus::Approved, $review->fresh()->status);
    }

    public function test_unknown_action_is_rejected(): void
    {
        $customer = $this->customer();
        $project = $this->project($customer);
        $review = $this->review($project);

        $this->actingAs($customer)->postJson($this->url($project, "reviews/{$review->id}/decision"), ['action' => 'delete'])->assertJsonValidationErrors('action');
    }

    public function test_contract_document_can_only_be_closed_by_signing(): void
    {
        Storage::fake('public');
        Mail::fake();
        $customer = $this->customer();
        $project = $this->project($customer);
        $review = $this->review($project, ReviewKind::Document, ['step_no' => 1, 'title' => '견적 · 계약서']);
        $url = $this->url($project, "reviews/{$review->id}/signature");

        $this->actingAs($customer)->postJson($this->url($project, "reviews/{$review->id}/decision"), ['action' => 'approve'])->assertStatus(409);

        $this->actingAs($customer)->postJson($url, ['signature' => 'data:image/png;base64,bm90LWEtcG5n'])->assertJsonValidationErrors('signature');
        $this->actingAs($customer)->postJson($url, ['signature' => 'data:text/html;base64,PGI+'])->assertJsonValidationErrors('signature');
        $this->actingAs($customer)->postJson($url, [])->assertJsonValidationErrors('signature');
        $this->assertSame(ReviewStatus::Pending, $review->fresh()->status);

        $this->actingAs($customer)->postJson($url, ['signature' => self::PNG])->assertOk()->assertJsonPath('status', 'signed');

        $review->refresh();
        $this->assertSame(ReviewStatus::Signed, $review->status);
        $this->assertNotNull($review->decided_at);
        $this->assertNotNull($review->signature_path);
        Storage::disk('public')->assertExists($review->signature_path);

        $this->actingAs($customer)->postJson($url, ['signature' => self::PNG])->assertStatus(409);
    }

    public function test_signature_is_not_accepted_for_other_documents(): void
    {
        Storage::fake('public');
        $customer = $this->customer();
        $project = $this->project($customer);
        $review = $this->review($project, ReviewKind::Document);

        $this->actingAs($customer)->postJson($this->url($project, "reviews/{$review->id}/signature"), ['signature' => self::PNG])->assertStatus(409);
        $this->assertSame(ReviewStatus::Pending, $review->fresh()->status);
        $this->assertNull($review->fresh()->signature_path);
    }

    public function test_managerless_project_notifies_all_active_admins(): void
    {
        Mail::fake();
        $a = User::factory()->admin()->create();
        $b = User::factory()->admin()->create();
        User::factory()->admin()->pending()->create();
        $customer = $this->customer();
        $project = $this->project($customer);
        $review = $this->review($project);

        $this->actingAs($customer)->postJson($this->url($project, "reviews/{$review->id}/decision"), ['action' => 'approve'])->assertOk();

        Mail::assertSent(CustomerActivity::class, fn (CustomerActivity $mail) => $mail->hasTo($a->email) && $mail->hasTo($b->email) && count($mail->to) === 2);
    }
}
