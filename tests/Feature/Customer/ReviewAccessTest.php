<?php

namespace Tests\Feature\Customer;

use App\Enums\ReviewKind;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewAccessTest extends TestCase
{
    use RefreshDatabase;
    use ReviewFixtures;

    public function test_guest_is_sent_to_login(): void
    {
        $project = $this->project($this->customer());
        $review = $this->review($project);

        $this->get($this->url($project, "reviews/{$review->id}"))->assertRedirect(route('login'));
        $this->get($this->url($project, 'maintenance'))->assertRedirect(route('login'));
    }

    public function test_owner_sees_each_review_kind(): void
    {
        $customer = $this->customer();
        $project = $this->project($customer);

        foreach ([ReviewKind::Document, ReviewKind::Design, ReviewKind::Final] as $kind) {
            $review = $this->review($project, $kind);
            $this->page($review);

            $this->actingAs($customer)->get($this->url($project, "reviews/{$review->id}"))
                ->assertOk()
                ->assertSee($project->title);
        }
    }

    public function test_other_customers_project_is_not_found(): void
    {
        $project = $this->project($this->customer());
        $review = $this->review($project);
        $page = $this->page($review);
        $stranger = $this->customer();

        $this->actingAs($stranger)->get($this->url($project, "reviews/{$review->id}"))->assertNotFound();
        $this->actingAs($stranger)->get($this->url($project, 'maintenance'))->assertNotFound();
        $this->actingAs($stranger)->postJson($this->url($project, "reviews/{$review->id}/comments"), [
            'review_page_id' => $page->id, 'pos_x' => 10, 'pos_y' => 10, 'body' => '남의 프로젝트',
        ])->assertNotFound();
        $this->actingAs($stranger)->postJson($this->url($project, "reviews/{$review->id}/decision"), ['action' => 'approve'])->assertNotFound();
        $this->actingAs($stranger)->post($this->url($project, 'maintenance'), [
            'types' => ['bug'], 'page_url' => 'a.co.kr', 'body' => '남의 프로젝트',
        ])->assertNotFound();

        $this->assertDatabaseCount('review_comments', 0);
        $this->assertDatabaseCount('maintenance_requests', 0);
    }

    public function test_review_of_another_project_is_not_found_under_my_project(): void
    {
        $customer = $this->customer();
        $mine = $this->project($customer);
        $other = $this->project($customer, ['title' => '다른 프로젝트']);
        $review = $this->review($other);

        $this->actingAs($customer)->get($this->url($mine, "reviews/{$review->id}"))->assertNotFound();
        $this->actingAs($customer)->postJson($this->url($mine, "reviews/{$review->id}/decision"), ['action' => 'approve'])->assertNotFound();
        $this->assertSame('pending', $review->fresh()->status->value);
    }
}
