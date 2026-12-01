<?php

namespace Tests\Feature\Site;

use App\Enums\InquiryStatus;
use App\Mail\InquiryReceived;
use App\Models\ChatbotConversation;
use App\Models\Inquiry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class InquiryTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, mixed> */
    private function payload(array $override = []): array
    {
        return array_merge([
            'name' => '김하늘',
            'email' => 'haneul@example.com',
            'phone' => '010-1234-5678',
            'company' => 'KUMU',
            'budget' => '500만 – 1,000만 원',
            'schedule' => '2027년 2월',
            'message' => "리뉴얼 견적을 문의합니다.\n예약 기능이 필요합니다.",
            'privacy' => '1',
        ], $override);
    }

    public function test_inquiry_is_stored_and_json_response_is_returned(): void
    {
        $response = $this->postJson(route('inquiries.store'), $this->payload());

        $response->assertOk()->assertJson(['ok' => true]);

        $inquiry = Inquiry::sole();
        $this->assertSame('김하늘', $inquiry->name);
        $this->assertSame('haneul@example.com', $inquiry->email);
        $this->assertSame(InquiryStatus::Received, $inquiry->status);
        $this->assertTrue($inquiry->privacy_agreed);
        $this->assertSame('127.0.0.1', $inquiry->ip_address);
        $this->assertNotNull($inquiry->user_agent);
    }

    public function test_plain_form_post_redirects_to_contact_with_flash(): void
    {
        $this->post(route('inquiries.store'), $this->payload())
            ->assertRedirect('/#contact')
            ->assertSessionHas('inquiry_sent');

        $this->assertSame(1, Inquiry::count());
    }

    public function test_validation_failure_returns_field_errors_and_saves_nothing(): void
    {
        $this->postJson(route('inquiries.store'), $this->payload(['email' => 'not-an-email', 'phone' => 'abc', 'message' => '', 'privacy' => null]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'phone', 'message', 'privacy']);

        $this->assertSame(0, Inquiry::count());
    }

    public function test_plain_form_failure_goes_back_to_contact_with_old_input(): void
    {
        $this->post(route('inquiries.store'), $this->payload(['name' => '', 'message' => '남기는 내용']))
            ->assertRedirect('/#contact')
            ->assertSessionHasErrors('name')
            ->assertSessionHasInput('message', '남기는 내용');
    }

    public function test_honeypot_is_answered_like_success_but_not_saved(): void
    {
        Mail::fake();
        config(['inquiry.notify_email' => 'admin@example.com']);

        $this->postJson(route('inquiries.store'), $this->payload(['website' => 'http://spam.example']))
            ->assertOk()->assertJson(['ok' => true]);

        $this->assertSame(0, Inquiry::count());
        Mail::assertNothingSent();
    }

    public function test_admin_is_notified_when_notify_email_is_configured(): void
    {
        Mail::fake();
        config(['inquiry.notify_email' => 'admin@example.com']);

        $this->postJson(route('inquiries.store'), $this->payload())->assertOk();

        Mail::assertSent(InquiryReceived::class, fn (InquiryReceived $mail) => $mail->hasTo('admin@example.com')
            && $mail->hasReplyTo('haneul@example.com')
            && $mail->inquiry->is(Inquiry::sole()));
    }

    public function test_no_mail_without_notify_email(): void
    {
        Mail::fake();
        config(['inquiry.notify_email' => null]);

        $this->postJson(route('inquiries.store'), $this->payload())->assertOk();

        Mail::assertNothingSent();
    }

    public function test_notification_mail_renders_inquiry_details(): void
    {
        $inquiry = Inquiry::create([
            'name' => '박서연', 'email' => 'seoyeon@example.com', 'phone' => '02-555-0193',
            'message' => '상세페이지 10종 문의', 'privacy_agreed' => true, 'status' => InquiryStatus::Received,
        ]);

        $html = (new InquiryReceived($inquiry))->render();

        $this->assertStringContainsString('박서연', $html);
        $this->assertStringContainsString('상세페이지 10종 문의', $html);
    }

    public function test_chatbot_conversation_is_marked_converted(): void
    {
        $conversation = ChatbotConversation::create(['session_key' => (string) Str::uuid(), 'ip_address' => '127.0.0.1']);

        $this->withSession(['chatbot_conversation_id' => $conversation->id])
            ->postJson(route('inquiries.store'), $this->payload())
            ->assertOk();

        $this->assertTrue($conversation->fresh()->converted);
    }

    public function test_submissions_are_throttled(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson(route('inquiries.store'), $this->payload())->assertOk();
        }

        $this->postJson(route('inquiries.store'), $this->payload())->assertStatus(429);
        $this->assertSame(5, Inquiry::count());
    }
}
