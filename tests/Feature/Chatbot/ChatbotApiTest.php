<?php

namespace Tests\Feature\Chatbot;

use App\Models\ChatbotConversation;
use App\Models\Setting;
use App\Services\Chatbot\ChatbotSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ChatbotApiTest extends TestCase
{
    use RefreshDatabase;

    private function ask(string $message)
    {
        return $this->postJson('/chatbot/messages', ['message' => $message]);
    }

    private function enableAi(string $key = 'sk-ant-api03-secret-3f9a', string $model = 'claude-haiku-4-5'): void
    {
        app(ChatbotSettings::class)->saveAi($key, $model);
    }

    public function test_open_creates_conversation_once_per_session(): void
    {
        $this->postJson('/chatbot/open')->assertOk()->assertJson(['messages' => []]);

        $id = session('chatbot_conversation_id');
        $this->assertNotNull($id);
        $this->assertSame(1, ChatbotConversation::query()->count());

        $this->postJson('/chatbot/open')->assertOk();
        $this->assertSame($id, session('chatbot_conversation_id'));
        $this->assertSame(1, ChatbotConversation::query()->count());
    }

    public function test_open_returns_previous_messages_of_the_session(): void
    {
        $this->ask('포트폴리오')->assertOk();

        $this->postJson('/chatbot/open')->assertOk()->assertJsonCount(2, 'messages')
            ->assertJsonPath('messages.0.role', 'user')
            ->assertJsonPath('messages.0.text', '포트폴리오')
            ->assertJsonPath('messages.1.role', 'assistant');
    }

    public function test_reopened_conversation_keeps_shortcut_links(): void
    {
        $sent = $this->ask('견적 문의')->assertOk()->json('reply.links');
        $this->ask('안녕하세요')->assertOk();

        $this->postJson('/chatbot/open')->assertOk()
            ->assertJsonPath('messages.1.links', $sent)
            ->assertJsonMissingPath('messages.0.links')
            ->assertJsonPath('messages.3.links', []);
    }

    public function test_without_api_key_answers_by_rules_with_links(): void
    {
        Http::fake();

        $quote = $this->ask('견적 문의')->assertOk()->assertJsonPath('reply.source', 'rule');
        $this->assertContains('/#contact', array_column($quote->json('reply.links'), 'href'));

        $portfolio = $this->ask('포트폴리오')->assertOk();
        $this->assertContains('/portfolio', array_column($portfolio->json('reply.links'), 'href'));

        $this->ask('진행 과정')->assertOk()->assertJsonPath('reply.source', 'rule');

        Http::assertNothingSent();
        $conversation = ChatbotConversation::query()->firstOrFail();
        $this->assertSame(6, $conversation->message_count);
        $this->assertSame(['user', 'assistant'], $conversation->messages()->limit(2)->pluck('role')->all());
        $this->assertSame('rule', $conversation->messages()->where('role', 'assistant')->first()->source);
    }

    public function test_rule_reply_follows_saved_tone(): void
    {
        Setting::put(ChatbotSettings::KEY, ['tone' => 'concise']);

        $this->ask('견적 문의')->assertJsonPath('reply.text', '견적은 범위·일정에 따라 다릅니다. 견적 문의 폼으로 접수하시면 안내드립니다.');
    }

    public function test_ai_reply_is_used_when_key_exists_and_counted(): void
    {
        $this->enableAi();
        Http::fake(['api.anthropic.com/*' => Http::response([
            'content' => [['type' => 'text', 'text' => '보통 8~12주 걸려요.']],
        ])]);

        $this->ask('제작 기간이 궁금해요')->assertOk()
            ->assertJsonPath('reply.source', 'ai')
            ->assertJsonPath('reply.text', '보통 8~12주 걸려요.');

        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://api.anthropic.com/v1/messages'
                && $request->hasHeader('x-api-key', 'sk-ant-api03-secret-3f9a')
                && $request->hasHeader('anthropic-version', '2023-06-01')
                && $request['model'] === 'claude-haiku-4-5'
                && str_contains($request['system'], 'fuse bot')
                && $request['messages'] === [['role' => 'user', 'content' => '제작 기간이 궁금해요']];
        });
        $this->assertSame(1, app(ChatbotSettings::class)->monthlyCount());
        $this->assertSame('ai', ChatbotConversation::query()->firstOrFail()->messages()->where('role', 'assistant')->value('source'));
    }

    public function test_ai_reply_to_quote_question_still_carries_links(): void
    {
        $this->enableAi();
        Http::fake(['api.anthropic.com/*' => Http::response(['content' => [['type' => 'text', 'text' => '견적은 폼으로 받아요.']]])]);

        $response = $this->ask('견적 문의')->assertJsonPath('reply.source', 'ai');
        $this->assertContains('/#contact', array_column($response->json('reply.links'), 'href'));
    }

    public function test_only_recent_ten_messages_are_sent_and_start_with_user(): void
    {
        $this->enableAi();
        Http::fake(['api.anthropic.com/*' => Http::response(['content' => [['type' => 'text', 'text' => '답']]])]);

        for ($i = 1; $i <= 8; $i++) {
            $this->ask("질문 {$i}")->assertOk();
        }

        Http::assertSent(function (Request $request) {
            if ($request['messages'][count($request['messages']) - 1]['content'] !== '질문 8') {
                return false;
            }
            $roles = array_column($request['messages'], 'role');

            return count($roles) === 9 && $roles[0] === 'user' && $roles[8] === 'user';
        });
    }

    public function test_failed_ai_call_falls_back_to_rules_without_counting(): void
    {
        $this->enableAi();
        Http::fake(['api.anthropic.com/*' => Http::response(['error' => 'overloaded'], 529)]);

        $this->ask('포트폴리오')->assertOk()->assertJsonPath('reply.source', 'rule');
        $this->assertSame(0, app(ChatbotSettings::class)->monthlyCount());
    }

    public function test_connection_error_and_empty_ai_text_fall_back_to_rules(): void
    {
        $this->enableAi();

        Http::fake(['api.anthropic.com/*' => fn () => throw new ConnectionException('timeout')]);
        $this->ask('견적 문의')->assertOk()->assertJsonPath('reply.source', 'rule');

        Http::fake(['api.anthropic.com/*' => Http::response(['content' => []])]);
        $this->ask('견적 문의')->assertOk()->assertJsonPath('reply.source', 'rule');
    }

    public function test_monthly_count_restarts_in_a_new_month(): void
    {
        $this->enableAi();
        Setting::put(ChatbotSettings::AI_KEY, [...Setting::query()->find(ChatbotSettings::AI_KEY)->value, 'monthly_count' => 412, 'month' => '2020-01']);

        $this->assertSame(0, app(ChatbotSettings::class)->monthlyCount());

        app(ChatbotSettings::class)->incrementMonthlyCount();
        $this->assertSame(1, app(ChatbotSettings::class)->monthlyCount());
    }

    public function test_session_is_limited_to_thirty_questions_per_hour(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->ask('안녕')->assertOk();
        }

        $this->ask('안녕')->assertStatus(429)->assertJsonStructure(['message']);
        $this->assertSame(60, ChatbotConversation::query()->firstOrFail()->message_count);
    }

    public function test_message_is_validated(): void
    {
        $this->ask('')->assertStatus(422)->assertJsonValidationErrors('message');
        $this->ask(str_repeat('가', 201))->assertStatus(422)->assertJsonValidationErrors('message');
        $this->assertSame(0, ChatbotConversation::query()->withCount('messages')->get()->sum('messages_count'));
    }
}
