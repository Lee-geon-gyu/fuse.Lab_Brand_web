<?php

namespace Tests\Feature\Customer;

use App\Enums\CommentStatus;
use App\Enums\ReviewKind;
use App\Enums\ReviewStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewCommentTest extends TestCase
{
    use RefreshDatabase;
    use ReviewFixtures;

    public function test_pin_is_created_updated_and_deleted(): void
    {
        $customer = $this->customer();
        $project = $this->project($customer);
        $review = $this->review($project);
        $page = $this->page($review);
        $base = $this->url($project, "reviews/{$review->id}/comments");

        $created = $this->actingAs($customer)->postJson($base, [
            'review_page_id' => $page->id, 'pos_x' => 47.5, 'pos_y' => 24.25, 'body' => '폰트를 굵게 해주세요.',
        ])->assertCreated()->assertJsonPath('comments.0.no', 1)->assertJsonPath('comments.0.editable', true);

        $id = $created->json('id');
        $this->assertDatabaseHas('review_comments', ['id' => $id, 'user_id' => $customer->id, 'status' => 'draft', 'review_page_id' => $page->id]);
        $this->assertEqualsWithDelta(47.5, (float) $created->json('comments.0.x'), 0.001);

        $this->actingAs($customer)->patchJson("$base/$id", ['body' => '더 굵게'])->assertOk()->assertJsonPath('comments.0.body', '더 굵게');

        $this->actingAs($customer)->deleteJson("$base/$id")->assertOk()->assertJsonCount(0, 'comments');
        $this->assertDatabaseMissing('review_comments', ['id' => $id]);
    }

    public function test_pin_needs_position_text_and_a_page_of_this_review(): void
    {
        $customer = $this->customer();
        $project = $this->project($customer);
        $review = $this->review($project);
        $page = $this->page($review);
        $foreign = $this->page($this->review($project, ReviewKind::Design, ['version' => 'v2']));
        $url = $this->url($project, "reviews/{$review->id}/comments");

        $this->actingAs($customer)->postJson($url, ['review_page_id' => $page->id, 'body' => '위치 없음'])->assertJsonValidationErrors(['pos_x', 'pos_y']);
        $this->actingAs($customer)->postJson($url, ['review_page_id' => $page->id, 'pos_x' => 120, 'pos_y' => 5, 'body' => '범위 밖'])->assertJsonValidationErrors('pos_x');
        $this->actingAs($customer)->postJson($url, ['review_page_id' => $page->id, 'pos_x' => 5, 'pos_y' => 5, 'body' => ''])->assertJsonValidationErrors('body');
        $this->actingAs($customer)->postJson($url, ['review_page_id' => $foreign->id, 'pos_x' => 5, 'pos_y' => 5, 'body' => '다른 요청의 화면'])->assertJsonValidationErrors('review_page_id');

        $this->assertDatabaseCount('review_comments', 0);
    }

    public function test_document_comment_keeps_paragraph_and_selected_text(): void
    {
        $customer = $this->customer();
        $project = $this->project($customer);
        $review = $this->review($project, ReviewKind::Document);
        $page = $this->page($review);

        $this->actingAs($customer)->postJson($this->url($project, "reviews/{$review->id}/comments"), [
            'review_page_id' => $page->id, 'anchor' => '2', 'quote' => '이벤트 게시판', 'body' => '오픈 때 같이 열고 싶습니다.',
        ])->assertCreated();

        $this->assertDatabaseHas('review_comments', ['review_id' => $review->id, 'anchor' => '2', 'quote' => '이벤트 게시판']);
    }

    public function test_sent_comments_and_decided_reviews_are_read_only(): void
    {
        $customer = $this->customer();
        $project = $this->project($customer);
        $review = $this->review($project);
        $page = $this->page($review);
        $sent = $review->comments()->create(['review_page_id' => $page->id, 'pos_x' => 1, 'pos_y' => 1, 'body' => '보낸 의견', 'status' => CommentStatus::Sent]);
        $base = $this->url($project, "reviews/{$review->id}/comments");

        $this->actingAs($customer)->patchJson("$base/{$sent->id}", ['body' => '바꿈'])->assertStatus(409);
        $this->actingAs($customer)->deleteJson("$base/{$sent->id}")->assertStatus(409);

        $review->update(['status' => ReviewStatus::Approved]);
        $this->actingAs($customer)->postJson($base, ['review_page_id' => $page->id, 'pos_x' => 5, 'pos_y' => 5, 'body' => '승인 뒤 의견'])->assertStatus(409);
        $this->assertSame('보낸 의견', $sent->fresh()->body);
        $this->assertDatabaseCount('review_comments', 1);
    }

    public function test_comment_of_another_review_is_not_found(): void
    {
        $customer = $this->customer();
        $project = $this->project($customer);
        $review = $this->review($project);
        $other = $this->review($project, ReviewKind::Design, ['version' => 'v2']);
        $comment = $other->comments()->create(['review_page_id' => $this->page($other)->id, 'pos_x' => 1, 'pos_y' => 1, 'body' => '다른 요청 의견']);

        $this->actingAs($customer)->patchJson($this->url($project, "reviews/{$review->id}/comments/{$comment->id}"), ['body' => '바꿈'])->assertNotFound();
        $this->assertSame('다른 요청 의견', $comment->fresh()->body);
    }
}
