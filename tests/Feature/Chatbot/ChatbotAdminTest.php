<?php

namespace Tests\Feature\Chatbot;

use App\Models\Setting;
use App\Models\User;
use App\Services\Chatbot\ChatbotSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ChatbotAdminTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'sk-ant-api03-abcdefghijklmnop-3f9a';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
    }

    private function admin(): static
    {
        return $this->actingAs(User::factory()->admin()->create());
    }

    private function form(array $overrides = []): array
    {
        return array_merge([
            'intent' => 'save',
            'name' => '퓨즈 봇',
            'greeting' => '편하게 물어보세요',
            'icon' => 'AI',
            'color' => '#22C55E',
            'tone' => 'calm',
            'welcome' => "안녕하세요\n무엇이든 물어보세요",
        ], $overrides);
    }

    public function test_only_admins_can_open_or_change_settings(): void
    {
        $this->get(route('admin.chatbot.edit'))->assertRedirect(route('admin.login'));
        $this->actingAs(User::factory()->create())->put(route('admin.chatbot.update'), $this->form())->assertRedirect(route('admin.login'));

        $this->assertNull(Setting::query()->find('chatbot'));
    }

    public function test_edit_page_shows_defaults_and_live_preview_widget(): void
    {
        $this->admin()->get(route('admin.chatbot.edit'))
            ->assertOk()
            ->assertSee('fuse bot')
            ->assertSee('무엇이든 물어보세요')
            ->assertSee('Live widget.')
            ->assertSee('연결 안 됨')
            ->assertSee('cb-launcher', false);
    }

    public function test_save_updates_widget_settings_and_normalizes_color(): void
    {
        $this->admin()->put(route('admin.chatbot.update'), $this->form())->assertRedirect(route('admin.chatbot.edit'));

        $this->assertSame([
            'name' => '퓨즈 봇',
            'greeting' => '편하게 물어보세요',
            'icon' => 'AI',
            'color' => '#22c55e',
            'tone' => 'calm',
            'welcome' => "안녕하세요\n무엇이든 물어보세요",
        ], Setting::query()->find('chatbot')->value);

        $html = view('site.partials.chatbot')->render();
        $this->assertStringContainsString('퓨즈 봇', $html);
        $this->assertStringContainsString('--cb-color: #22c55e', $html);
    }

    public function test_draft_is_kept_apart_and_only_shown_in_admin_form(): void
    {
        $this->admin()->put(route('admin.chatbot.update'), $this->form(['name' => '저장본']));
        $this->put(route('admin.chatbot.update'), $this->form(['intent' => 'draft', 'name' => '임시본']))->assertRedirect();

        $this->assertSame('저장본', Setting::query()->find('chatbot')->value['name']);
        $this->assertSame('임시본', Setting::query()->find('chatbot.draft')->value['name']);

        $this->get(route('admin.chatbot.edit'))->assertSee('임시저장한 내용을 불러왔어요')->assertSee('임시본');
        $this->assertStringContainsString('저장본', view('site.partials.chatbot')->render());
        $this->assertStringNotContainsString('임시본', view('site.partials.chatbot')->render());

        $this->put(route('admin.chatbot.update'), $this->form(['name' => '최종본']));
        $this->assertNull(Setting::query()->find('chatbot.draft'));
    }

    public function test_invalid_settings_are_rejected(): void
    {
        $this->admin()->put(route('admin.chatbot.update'), $this->form(['name' => '', 'color' => '#zzz', 'tone' => 'rude', 'icon' => '*']))
            ->assertSessionHasErrors(['name', 'color', 'tone', 'icon']);

        $this->assertNull(Setting::query()->find('chatbot'));
    }

    public function test_uploaded_icon_is_stored_and_replaced_icon_file_is_deleted(): void
    {
        $this->admin()->put(route('admin.chatbot.update'), $this->form([
            'icon' => 'custom',
            'icon_file' => UploadedFile::fake()->image('logo.png', 64, 64),
        ]))->assertSessionHasNoErrors();

        $icon = Setting::query()->find('chatbot')->value['icon'];
        $this->assertStringStartsWith('chatbot/icons/', $icon);
        Storage::disk('public')->assertExists($icon);
        $this->assertStringContainsString(Storage::disk('public')->url($icon), view('site.partials.chatbot')->render());

        // 파일을 다시 올리지 않고 저장하면 기존 업로드 아이콘 유지
        $this->put(route('admin.chatbot.update'), $this->form(['icon' => 'custom']))->assertSessionHasNoErrors();
        $this->assertSame($icon, Setting::query()->find('chatbot')->value['icon']);

        // 글자 아이콘으로 바꾸면 업로드 파일 삭제
        $this->put(route('admin.chatbot.update'), $this->form(['icon' => '?']));
        Storage::disk('public')->assertMissing($icon);
    }

    public function test_custom_icon_requires_a_file_and_rejects_non_images(): void
    {
        $this->admin()->put(route('admin.chatbot.update'), $this->form(['icon' => 'custom']))->assertSessionHasErrors('icon_file');
        $this->put(route('admin.chatbot.update'), $this->form(['icon' => 'custom', 'icon_file' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')]))
            ->assertSessionHasErrors('icon_file');
        $this->assertNull(Setting::query()->find('chatbot'));
    }

    public function test_reset_restores_defaults_and_removes_draft_and_icon_file(): void
    {
        $this->admin()->put(route('admin.chatbot.update'), $this->form(['icon' => 'custom', 'icon_file' => UploadedFile::fake()->image('a.png')]));
        $icon = Setting::query()->find('chatbot')->value['icon'];
        $this->put(route('admin.chatbot.update'), $this->form(['intent' => 'draft', 'icon' => 'custom']));

        $this->delete(route('admin.chatbot.reset'))->assertRedirect(route('admin.chatbot.edit'));

        $this->assertNull(Setting::query()->find('chatbot'));
        $this->assertNull(Setting::query()->find('chatbot.draft'));
        Storage::disk('public')->assertMissing($icon);
        $this->assertSame('fuse bot', app(ChatbotSettings::class)->current()['name']);
    }

    public function test_api_key_is_encrypted_masked_and_kept_when_left_blank(): void
    {
        $this->admin()->put(route('admin.chatbot.ai.update'), ['api_key' => self::KEY, 'model' => 'claude-haiku-4-5'])
            ->assertRedirect(route('admin.chatbot.edit'));

        $stored = Setting::query()->find('chatbot.ai')->value;
        $this->assertNotSame(self::KEY, $stored['api_key']);
        $this->assertSame(self::KEY, Crypt::decryptString($stored['api_key']));
        $this->assertSame('claude-haiku-4-5', $stored['model']);

        $page = $this->get(route('admin.chatbot.edit'))->assertOk()->assertSee('연결됨 · 이번 달 0회 응답');
        $page->assertSee('sk-ant-'.str_repeat('•', 16).'3f9a')->assertDontSee(self::KEY)->assertDontSee($stored['api_key']);

        // 키를 비워 두면 모델만 바뀜
        $this->put(route('admin.chatbot.ai.update'), ['api_key' => '', 'model' => 'claude-sonnet-5-5'])->assertSessionHasNoErrors();
        $this->assertSame(self::KEY, app(ChatbotSettings::class)->apiKey());
        $this->assertSame('claude-sonnet-5-5', app(ChatbotSettings::class)->ai()['model']);
    }

    public function test_api_key_can_be_deleted_and_unknown_models_are_rejected(): void
    {
        $this->admin()->put(route('admin.chatbot.ai.update'), ['api_key' => self::KEY, 'model' => 'claude-haiku-4-5']);
        $this->put(route('admin.chatbot.ai.update'), ['api_key' => '', 'model' => 'gpt-4'])->assertSessionHasErrors('model');
        $this->put(route('admin.chatbot.ai.update'), ['api_key' => "bad key\n", 'model' => 'claude-haiku-4-5'])->assertSessionHasErrors('api_key');

        $this->delete(route('admin.chatbot.ai.destroy'))->assertRedirect(route('admin.chatbot.edit'));

        $this->assertNull(app(ChatbotSettings::class)->apiKey());
        $this->assertNull(Setting::query()->find('chatbot.ai')->value['api_key']);
        $this->get(route('admin.chatbot.edit'))->assertSee('연결 안 됨');
    }
}
