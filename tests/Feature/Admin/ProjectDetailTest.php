<?php

namespace Tests\Feature\Admin;

use App\Enums\CommentStatus;
use App\Enums\PaymentStatus;
use App\Enums\RequestStatus;
use App\Enums\ReviewStatus;
use App\Mail\ReviewRequested;
use App\Models\Attachment;
use App\Models\ChecklistItem;
use App\Models\IssueReport;
use App\Models\MaintenanceRequest;
use App\Models\Review;
use App\Models\ReviewComment;
use App\Models\ReviewPage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class ProjectDetailTest extends ProjectTestCase
{
    public function test_updates_can_be_added_and_deleted(): void
    {
        $project = $this->makeProject();

        $this->actingAs($this->admin)
            ->post(route('admin.projects.updates.store', $project), ['step_no' => 2, 'title' => '기획서 초안 공유', 'body' => '내용'])
            ->assertRedirect(route('admin.projects.show', [$project, 'tab' => 'updates']));

        $update = $project->updates()->firstOrFail();
        $this->assertSame('기획서 초안 공유', $update->title);
        $this->assertSame(2, $update->step_no->value);

        $this->actingAs($this->admin)->post(route('admin.projects.updates.store', $project), ['step_no' => 2, 'title' => ''])->assertSessionHasErrors('title');

        $this->actingAs($this->admin)->delete(route('admin.projects.updates.destroy', [$project, $update]));
        $this->assertDatabaseCount('project_updates', 0);
    }

    public function test_update_of_another_project_is_not_reachable(): void
    {
        $project = $this->makeProject();
        $other = $this->makeProject();
        $update = $other->updates()->create(['step_no' => 1, 'title' => '다른 프로젝트']);

        $this->actingAs($this->admin)->delete(route('admin.projects.updates.destroy', [$project, $update]))->assertNotFound();
        $this->assertDatabaseCount('project_updates', 1);
    }

    public function test_files_are_stored_on_the_private_local_disk_or_as_links(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $project = $this->makeProject();

        $this->actingAs($this->admin)->post(route('admin.projects.files.store', $project), [
            'title' => '기획서',
            'step_no' => 2,
            'file' => UploadedFile::fake()->create('plan.pdf', 120, 'application/pdf'),
        ])->assertRedirect(route('admin.projects.show', [$project, 'tab' => 'files']));

        $file = $project->files()->firstOrFail();
        $this->assertSame('PDF', $file->kind);
        $this->assertNull($file->url);
        $this->assertStringStartsWith("projects/{$project->id}/", $file->path);
        Storage::disk('local')->assertExists($file->path);
        $this->assertEmpty(Storage::disk('public')->allFiles());

        $download = $this->actingAs($this->admin)->get(route('admin.projects.files.download', [$project, $file]))->assertOk();
        $this->assertStringContainsString(rawurlencode('기획서.pdf'), $download->headers->get('content-disposition'));

        $this->actingAs($this->admin)->post(route('admin.projects.files.store', $project), ['title' => '디자인 파일', 'kind' => 'Figma', 'url' => 'https://figma.com/file/abc']);
        $link = $project->files()->where('title', '디자인 파일')->firstOrFail();
        $this->assertNull($link->path);
        $this->assertSame('https://figma.com/file/abc', $link->url);

        $this->actingAs($this->admin)->delete(route('admin.projects.files.destroy', [$project, $file]));
        Storage::disk('local')->assertMissing($file->path);
        $this->assertDatabaseMissing('project_files', ['id' => $file->id]);
    }

    public function test_file_needs_exactly_one_of_upload_or_link(): void
    {
        Storage::fake('local');
        $project = $this->makeProject();

        $this->actingAs($this->admin)->post(route('admin.projects.files.store', $project), ['title' => '빈 산출물'])
            ->assertSessionHasErrors(['file', 'url']);

        $this->actingAs($this->admin)->post(route('admin.projects.files.store', $project), [
            'title' => '둘 다',
            'url' => 'https://example.com',
            'file' => UploadedFile::fake()->create('a.pdf', 10),
        ])->assertSessionHasErrors('file');

        $this->assertDatabaseCount('project_files', 0);
    }

    public function test_payment_status_sets_paid_date(): void
    {
        $project = $this->makeProject();

        $this->actingAs($this->admin)->post(route('admin.projects.payments.store', $project), ['label' => '착수금', 'amount' => '3,600,000', 'status' => 'pending', 'paid_on' => '2026-12-01']);
        $payment = $project->payments()->firstOrFail();
        $this->assertSame(3600000, (int) $payment->amount);
        $this->assertNull($payment->paid_on);

        $this->actingAs($this->admin)->put(route('admin.projects.payments.update', [$project, $payment]), ['status' => 'paid', 'paid_on' => '2026-12-05'])->assertSessionHasNoErrors();
        $payment->refresh();
        $this->assertSame(PaymentStatus::Paid, $payment->status);
        $this->assertSame('2026-12-05', $payment->paid_on->toDateString());
        $this->assertSame('착수금', $payment->label);

        $this->actingAs($this->admin)->put(route('admin.projects.payments.update', [$project, $payment]), ['status' => 'pending']);
        $this->assertNull($payment->fresh()->paid_on);
    }

    public function test_design_review_uploads_screens_and_mails_the_customer(): void
    {
        Storage::fake('public');
        Mail::fake();
        $customer = User::factory()->create(['notify_email' => true]);
        $project = $this->makeProject($customer);

        $response = $this->actingAs($this->admin)->post(route('admin.projects.reviews.store', $project), [
            'kind' => 'design',
            'step_no' => 4,
            'title' => '메인 시안 확인',
            'version' => 'v1',
            'due_on' => '2026-12-20',
            'pages' => [
                ['title' => '메인', 'image' => UploadedFile::fake()->image('main.png', 800, 600)],
                ['title' => '서브', 'image' => UploadedFile::fake()->image('sub.jpg', 800, 600)],
            ],
        ]);

        $review = Review::query()->firstOrFail();
        $response->assertRedirect(route('admin.projects.reviews.edit', [$project, $review]));
        $this->assertSame(ReviewStatus::Pending, $review->status);
        $this->assertSame('design', $review->kind->value);

        $pages = $review->pages()->get();
        $this->assertSame(['메인', '서브'], $pages->pluck('title')->all());
        foreach ($pages as $page) {
            Storage::disk('public')->assertExists($page->image_path);
        }

        Mail::assertSent(ReviewRequested::class, fn ($mail) => $mail->hasTo($customer->email)
            && $mail->review->is($review)
            && str_contains($mail->render(), route('customer.reviews.show', [$project, $review])));
    }

    public function test_no_mail_when_customer_turned_notifications_off(): void
    {
        Storage::fake('public');
        Mail::fake();
        $project = $this->makeProject(User::factory()->create(['notify_email' => false]));

        $this->actingAs($this->admin)->post(route('admin.projects.reviews.store', $project), [
            'kind' => 'document', 'step_no' => 2, 'title' => '기획서', 'version' => 'v1',
            'pages' => [['title' => '개요', 'content' => '<p>본문</p>']],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('reviews', 1);
        Mail::assertNothingSent();
    }

    public function test_new_design_screen_requires_an_image(): void
    {
        Storage::fake('public');
        $project = $this->makeProject();

        $this->actingAs($this->admin)->post(route('admin.projects.reviews.store', $project), [
            'kind' => 'design', 'step_no' => 4, 'title' => '시안', 'version' => 'v1',
            'pages' => [['title' => '이미지 없음']],
        ])->assertSessionHasErrors('pages.0.image');

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_review_pages_are_synced_on_update(): void
    {
        Storage::fake('public');
        Mail::fake();
        $project = $this->makeProject();

        $this->actingAs($this->admin)->post(route('admin.projects.reviews.store', $project), [
            'kind' => 'design', 'step_no' => 4, 'title' => '시안', 'version' => 'v1',
            'pages' => [
                ['title' => 'A', 'image' => UploadedFile::fake()->image('a.png')],
                ['title' => 'B', 'image' => UploadedFile::fake()->image('b.png')],
            ],
        ]);
        $review = Review::query()->firstOrFail();
        [$a, $b] = $review->pages()->get()->all();
        $oldPathA = $a->image_path;
        $oldPathB = $b->image_path;

        // A 는 이미지 교체 + 두 번째로, B 는 삭제, C 는 새로 추가
        $this->actingAs($this->admin)->put(route('admin.projects.reviews.update', [$project, $review]), [
            'step_no' => 4, 'title' => '시안 v2', 'version' => 'v2',
            'pages' => [
                ['id' => $a->id, 'title' => 'A 수정', 'image' => UploadedFile::fake()->image('a2.png')],
                ['title' => 'C', 'image' => UploadedFile::fake()->image('c.png')],
            ],
        ])->assertSessionHasNoErrors();

        $review->refresh();
        $this->assertSame('v2', $review->version);
        $pages = $review->pages()->get();
        $this->assertSame(['A 수정', 'C'], $pages->pluck('title')->all());
        $this->assertSame($a->id, $pages[0]->id);
        $this->assertNotSame($oldPathA, $pages[0]->image_path);
        Storage::disk('public')->assertMissing($oldPathA);
        Storage::disk('public')->assertMissing($oldPathB);
        Storage::disk('public')->assertExists($pages[0]->image_path);
        $this->assertDatabaseMissing('review_pages', ['id' => $b->id]);
    }

    public function test_final_review_edits_checklist_and_can_be_reopened(): void
    {
        Mail::fake();
        $project = $this->makeProject();

        $this->actingAs($this->admin)->post(route('admin.projects.reviews.store', $project), [
            'kind' => 'final', 'step_no' => 6, 'title' => '최종 검수', 'version' => 'v1',
            'checklist' => [['label' => '모바일 메뉴'], ['label' => '문의 폼']],
        ])->assertSessionHasNoErrors();

        $review = Review::query()->firstOrFail();
        $items = $review->checklistItems()->get();
        $this->assertSame(['모바일 메뉴', '문의 폼'], $items->pluck('label')->all());
        $items[0]->update(['checked_at' => now()]);

        $review->update(['status' => ReviewStatus::ChangesRequested, 'decided_at' => now(), 'decided_by' => $project->customer_id]);

        $this->actingAs($this->admin)->put(route('admin.projects.reviews.update', [$project, $review]), [
            'step_no' => 6, 'title' => '최종 검수', 'version' => 'v2', 'reopen' => '1',
            'checklist' => [['id' => $items[0]->id, 'label' => '모바일 메뉴 (수정)'], ['label' => '속도']],
        ])->assertSessionHasNoErrors();

        $review->refresh();
        $this->assertSame(ReviewStatus::Pending, $review->status);
        $this->assertNull($review->decided_at);
        $kept = ChecklistItem::query()->find($items[0]->id);
        $this->assertSame('모바일 메뉴 (수정)', $kept->label);
        $this->assertNotNull($kept->checked_at);
        $this->assertSame(['모바일 메뉴 (수정)', '속도'], $review->checklistItems()->pluck('label')->all());
        $this->assertDatabaseMissing('checklist_items', ['id' => $items[1]->id]);
        Mail::assertSent(ReviewRequested::class, 2);
    }

    public function test_review_edit_page_shows_response_and_comments(): void
    {
        Storage::fake('public');
        $project = $this->makeProject();
        $review = $project->reviews()->create(['step_no' => 4, 'kind' => 'design', 'title' => '시안', 'status' => ReviewStatus::ChangesRequested, 'overall_comment' => '전체적으로 수정 부탁', 'decided_at' => now(), 'decided_by' => $project->customer_id]);
        $page = ReviewPage::query()->create(['review_id' => $review->id, 'title' => '메인 화면', 'sort_order' => 0]);
        ReviewComment::query()->create(['review_id' => $review->id, 'review_page_id' => $page->id, 'user_id' => $project->customer_id, 'pos_x' => 40, 'pos_y' => 20, 'body' => '로고를 키워 주세요', 'status' => CommentStatus::Sent]);
        ReviewComment::query()->create(['review_id' => $review->id, 'review_page_id' => $page->id, 'user_id' => $project->customer_id, 'body' => '작성 중인 의견', 'status' => CommentStatus::Draft]);

        $this->actingAs($this->admin)->get(route('admin.projects.reviews.edit', [$project, $review]))
            ->assertOk()
            ->assertSee('전체적으로 수정 부탁')
            ->assertSee('로고를 키워 주세요')
            ->assertDontSee('작성 중인 의견')
            ->assertSee('수정 요청');
    }

    public function test_comment_can_be_resolved_and_reopened(): void
    {
        $project = $this->makeProject();
        $review = $project->reviews()->create(['step_no' => 4, 'kind' => 'design', 'title' => '시안']);
        $comment = ReviewComment::query()->create(['review_id' => $review->id, 'user_id' => $project->customer_id, 'body' => '수정해 주세요', 'status' => CommentStatus::Sent]);

        $this->actingAs($this->admin)
            ->put(route('admin.projects.reviews.comments.update', [$project, $review, $comment]), ['status' => 'resolved'])
            ->assertRedirect(route('admin.projects.reviews.edit', [$project, $review]).'#comments');
        $this->assertSame(CommentStatus::Resolved, $comment->fresh()->status);

        $this->actingAs($this->admin)->put(route('admin.projects.reviews.comments.update', [$project, $review, $comment]), ['status' => 'sent']);
        $this->assertSame(CommentStatus::Sent, $comment->fresh()->status);

        $this->actingAs($this->admin)->put(route('admin.projects.reviews.comments.update', [$project, $review, $comment]), ['status' => 'draft'])->assertSessionHasErrors('status');
    }

    public function test_customers_cannot_resolve_comments(): void
    {
        $customer = User::factory()->create();
        $project = $this->makeProject($customer);
        $review = $project->reviews()->create(['step_no' => 4, 'kind' => 'design', 'title' => '시안']);
        $comment = ReviewComment::query()->create(['review_id' => $review->id, 'user_id' => $customer->id, 'body' => '의견', 'status' => CommentStatus::Sent]);

        $this->actingAs($customer)
            ->putJson(route('admin.projects.reviews.comments.update', [$project, $review, $comment]), ['status' => 'resolved'])
            ->assertForbidden();

        $this->assertSame(CommentStatus::Sent, $comment->fresh()->status);
    }

    public function test_comment_of_another_review_is_not_found(): void
    {
        $project = $this->makeProject();
        $review = $project->reviews()->create(['step_no' => 4, 'kind' => 'design', 'title' => '시안 1']);
        $other = $project->reviews()->create(['step_no' => 4, 'kind' => 'design', 'title' => '시안 2']);
        $comment = ReviewComment::query()->create(['review_id' => $other->id, 'body' => '의견', 'status' => CommentStatus::Sent]);

        $this->actingAs($this->admin)
            ->put(route('admin.projects.reviews.comments.update', [$project, $review, $comment]), ['status' => 'resolved'])
            ->assertNotFound();
    }

    public function test_review_delete_removes_images(): void
    {
        Storage::fake('public');
        Mail::fake();
        $project = $this->makeProject();

        $this->actingAs($this->admin)->post(route('admin.projects.reviews.store', $project), [
            'kind' => 'design', 'step_no' => 4, 'title' => '시안', 'version' => 'v1',
            'pages' => [['title' => 'A', 'image' => UploadedFile::fake()->image('a.png')]],
        ]);
        $review = Review::query()->firstOrFail();
        $path = $review->pages()->firstOrFail()->image_path;

        $this->actingAs($this->admin)->delete(route('admin.projects.reviews.destroy', [$project, $review]))
            ->assertRedirect(route('admin.projects.show', [$project, 'tab' => 'reviews']));

        $this->assertDatabaseCount('reviews', 0);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_issue_and_maintenance_status_can_be_changed(): void
    {
        $project = $this->makeProject();
        $issue = IssueReport::query()->create(['project_id' => $project->id, 'title' => '메뉴 깨짐']);
        $request = MaintenanceRequest::query()->create(['project_id' => $project->id, 'title' => '배너 교체', 'types' => ['design'], 'page_url' => 'https://example.com', 'body' => '교체 요청']);

        $this->actingAs($this->admin)->put(route('admin.projects.issues.update', [$project, $issue]), ['status' => 'in_progress'])
            ->assertRedirect(route('admin.projects.show', [$project, 'tab' => 'issues']));
        $this->assertSame(RequestStatus::InProgress, $issue->fresh()->status);

        $this->actingAs($this->admin)->put(route('admin.projects.maintenance.update', [$project, $request]), ['status' => 'done']);
        $this->assertSame(RequestStatus::Done, $request->fresh()->status);

        $this->actingAs($this->admin)->put(route('admin.projects.issues.update', [$project, $issue]), ['status' => 'bogus'])->assertSessionHasErrors('status');
    }

    public function test_maintenance_attachment_is_viewable_by_admin_only(): void
    {
        Storage::fake('local');
        $customer = User::factory()->create();
        $project = $this->makeProject($customer);
        $request = MaintenanceRequest::query()->create(['project_id' => $project->id, 'title' => '배너', 'types' => ['design'], 'page_url' => 'https://example.com', 'body' => '본문']);
        Storage::disk('local')->put('maintenance/shot.png', 'png-bytes');
        $attachment = $request->attachments()->create(['disk' => 'local', 'path' => 'maintenance/shot.png', 'original_name' => 'shot.png', 'mime' => 'image/png', 'size' => 9]);

        $url = route('admin.projects.maintenance.attachments.show', [$project, $request, $attachment]);
        $this->actingAs($this->admin)->get($url)->assertOk();
        $this->actingAs($customer)->getJson($url)->assertForbidden();
        $this->actingAs($this->admin)->get($this->urlWithOtherRequest($project, $attachment))->assertNotFound();
    }

    private function urlWithOtherRequest($project, Attachment $attachment): string
    {
        $other = MaintenanceRequest::query()->create(['project_id' => $project->id, 'title' => '다른 요청', 'types' => ['bug'], 'page_url' => 'https://example.com', 'body' => '본문']);

        return route('admin.projects.maintenance.attachments.show', [$project, $other, $attachment]);
    }
}
