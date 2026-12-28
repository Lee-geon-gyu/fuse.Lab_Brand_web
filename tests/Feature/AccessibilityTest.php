<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_site_and_admin_start_with_skip_link_to_main(): void
    {
        $admin = User::factory()->admin()->create();

        foreach ([route('home'), route('login'), route('portfolio.index')] as $url) {
            $this->get($url)->assertOk()->assertSee('href="#content" class="skip-link"', false)->assertSee('<main id="content" tabindex="-1"', false);
        }
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('href="#content" class="skip-link"', false)->assertSee('<main id="content" tabindex="-1"', false);
    }

    public function test_toggles_have_accessible_names(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.posts.create'))->assertOk()
            ->assertSee('role="switch" aria-label="노출"', false)->assertSee('role="switch" aria-label="목록 맨 위에 고정"', false);
    }
}
