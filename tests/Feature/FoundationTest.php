<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\PageSlot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_slot_uses_saved_value_and_escapes_by_type(): void
    {
        $page = Page::query()->create(['key' => 'home', 'title' => '메인', 'path' => '/']);
        PageSlot::query()->create(['page_id' => $page->id, 'key' => 'home.title', 'value' => "<b>A</b>\nB"]);

        $this->assertSame('기본', (string) slot('home.missing', '기본'));
        $this->assertSame("<b>A</b>\nB", slot('home.title', '기본'));
        $this->assertSame('&lt;b&gt;A&lt;/b&gt;<br>'."\nB", (string) slot('home.title', '기본', 'multiline'));
        $this->assertSame("<b>A</b>\nB", (string) slot('home.title', '기본', 'html'));
    }

    public function test_admin_area_rejects_customers_and_pending_admins(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));

        $this->actingAs(User::factory()->create())->get('/admin')->assertRedirect(route('admin.login'));
        $this->assertGuest('admin');

        $this->actingAs(User::factory()->admin()->pending()->create())->get('/admin')->assertRedirect(route('admin.login'));
        $this->actingAs(User::factory()->admin()->create())->get('/admin')->assertOk();
    }

    public function test_visits_are_counted_once_per_visitor_per_day(): void
    {
        $first = $this->get('/');
        $cookie = collect($first->headers->getCookies())->firstWhere(fn ($c) => $c->getName() === 'fl_visit');
        $this->withCookie('fl_visit', now()->toDateString())->get('/');

        $this->assertNotNull($cookie);
        $this->assertDatabaseHas('visit_stats', ['date' => now()->toDateString(), 'visitors' => 1, 'page_views' => 2]);
    }
}
