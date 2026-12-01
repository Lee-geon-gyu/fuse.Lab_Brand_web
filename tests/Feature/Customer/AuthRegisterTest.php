<?php

namespace Tests\Feature\Customer;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Mail\Customer\EmailCodeMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AuthRegisterTest extends TestCase
{
    use RefreshDatabase;

    /** 인증 코드를 요청하고 메일에 담긴 코드를 돌려줌 */
    private function requestCode(string $email = 'new@kumu.co.kr'): string
    {
        Mail::fake();
        $this->postJson('/register/email-code', ['email' => $email])->assertOk();

        $code = null;
        Mail::assertSent(EmailCodeMail::class, function (EmailCodeMail $mail) use (&$code) {
            $code = $mail->code;

            return true;
        });

        return $code;
    }

    private function payload(string $code, array $overrides = []): array
    {
        return [
            'name' => '김고객',
            'email' => 'new@kumu.co.kr',
            'email_code' => $code,
            'password' => 'Secret!234',
            'password_confirmation' => 'Secret!234',
            'phone' => '010-1234-5678',
            'company' => 'KUMU',
            'terms' => '1',
            'privacy' => '1',
            ...$overrides,
        ];
    }

    public function test_register_page_renders(): void
    {
        $this->get('/register')->assertOk()->assertSee('Sign up')->assertSee('인증 요청');
    }

    public function test_registration_creates_an_active_customer_and_signs_in(): void
    {
        $code = $this->requestCode();

        $this->post('/register', $this->payload($code, ['marketing' => '1']))->assertRedirect(route('customer.home'));

        $user = User::query()->where('email', 'new@kumu.co.kr')->firstOrFail();
        $this->assertSame(UserRole::Customer, $user->role);
        $this->assertSame(UserStatus::Active, $user->status);
        $this->assertSame('010-1234-5678', $user->phone);
        $this->assertNotNull($user->marketing_agreed_at);
        $this->assertNotNull($user->email_verified_at);
        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_code_and_mismatched_password_are_rejected(): void
    {
        $this->requestCode();

        $this->post('/register', $this->payload('000000'))->assertSessionHasErrors(['email_code']);
        $this->post('/register', $this->payload('000000', ['password_confirmation' => 'Different!1']))
            ->assertSessionHasErrors(['password_confirmation' => '비밀번호가 일치하지 않습니다.']);

        $this->assertDatabaseMissing('users', ['email' => 'new@kumu.co.kr']);
    }

    public function test_code_is_tied_to_its_email(): void
    {
        $code = $this->requestCode('new@kumu.co.kr');

        $this->post('/register', $this->payload($code, ['email' => 'other@kumu.co.kr']))->assertSessionHasErrors('email_code');
    }

    public function test_required_fields_and_terms_are_validated(): void
    {
        $code = $this->requestCode();

        $this->post('/register', $this->payload($code, ['name' => '', 'phone' => '', 'terms' => null, 'privacy' => null, 'password' => 'short', 'password_confirmation' => 'short']))
            ->assertSessionHasErrors(['name', 'phone', 'terms', 'privacy', 'password']);
    }

    public function test_code_is_used_up_after_registration(): void
    {
        $code = $this->requestCode();
        $this->post('/register', $this->payload($code))->assertRedirect(route('customer.home'));
        auth()->logout();

        $this->post('/register', $this->payload($code, ['email' => 'new@kumu.co.kr']))->assertSessionHasErrors('email');
    }

    public function test_code_cannot_be_requested_for_registered_emails(): void
    {
        User::factory()->create(['email' => 'kim@kumu.co.kr', 'password' => 'Secret!234']);
        User::factory()->admin()->create(['email' => 'admin@fuselab.example']);
        Mail::fake();

        $this->postJson('/register/email-code', ['email' => 'kim@kumu.co.kr'])->assertStatus(422)->assertJsonValidationErrors(['email']);
        $this->postJson('/register/email-code', ['email' => 'admin@fuselab.example'])->assertStatus(422);
        Mail::assertNothingSent();
    }

    public function test_passwordless_customer_created_by_admin_is_claimed_by_registration(): void
    {
        $invited = User::factory()->create(['email' => 'new@kumu.co.kr', 'password' => null, 'name' => '임시']);
        $code = $this->requestCode();

        $this->post('/register', $this->payload($code))->assertRedirect(route('customer.home'));

        $this->assertSame(1, User::query()->where('email', 'new@kumu.co.kr')->count());
        $this->assertSame('김고객', $invited->fresh()->name);
        $this->assertNotNull($invited->fresh()->password);
        $this->assertAuthenticatedAs($invited);
    }

    public function test_code_requests_are_limited_per_email(): void
    {
        Mail::fake();

        foreach (range(1, 3) as $_) {
            $this->postJson('/register/email-code', ['email' => 'new@kumu.co.kr'])->assertOk();
        }

        $this->postJson('/register/email-code', ['email' => 'new@kumu.co.kr'])->assertStatus(429);
    }
}
