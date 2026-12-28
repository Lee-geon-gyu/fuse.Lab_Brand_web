<?php

namespace Tests\Feature;

use App\Http\Middleware\ReplaceHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class HistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_pages_are_not_stored_by_the_browser(): void
    {
        $this->get('/login')->assertHeader('Cache-Control', 'no-store, private');
        $this->get('/admin/login')->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_public_pages_are_stored_only_for_guests(): void
    {
        $this->assertStringNotContainsString('no-store', (string) $this->get('/portfolio')->headers->get('Cache-Control'));

        Auth::guard('web')->login(User::factory()->create());
        $this->get('/portfolio')->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_scripted_form_receives_the_redirect_address_and_keeps_validation_errors(): void
    {
        $this->from('/login')
            ->withHeader(ReplaceHistory::HEADER, '1')
            ->post('/login', [])
            ->assertOk()
            ->assertExactJson(['location' => url('/login')])
            ->assertSessionHasErrors('email');
    }

    public function test_plain_form_is_still_redirected(): void
    {
        $this->from('/login')->post('/login', [])->assertRedirect('/login');
    }
}
