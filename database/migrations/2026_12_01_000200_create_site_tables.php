<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inquiries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('company')->nullable();
            $table->string('email');
            $table->string('phone', 30)->nullable();
            $table->string('budget')->nullable();
            $table->string('schedule')->nullable();
            $table->string('category')->nullable();
            $table->text('message');
            $table->boolean('privacy_agreed')->default(false);
            // received: 접수 완료, reviewing: 검토 중, waiting: 답변 대기, done: 처리 완료, rejected: 반려
            $table->string('status', 20)->default('received')->index();
            $table->text('admin_memo')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // 크론이 없으므로 방문 집계는 요청 시점에 일 단위로 바로 더함
        Schema::create('visit_stats', function (Blueprint $table) {
            $table->date('date')->primary();
            $table->unsignedInteger('visitors')->default(0);
            $table->unsignedInteger('page_views')->default(0);
        });

        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            // 문구 키 앞부분이자 관리 식별자 (예: portfolio)
            $table->string('key', 50)->unique();
            $table->string('title');
            // 사이트 주소 (예: /portfolio)
            $table->string('path')->unique();
            // blade: 기존 Blade 화면, custom: 관리자가 HTML 로 만든 화면
            $table->string('kind', 20)->default('blade');
            // blade 화면의 뷰 이름 (예: site.portfolio.index)
            $table->string('view')->nullable();
            $table->longText('html')->nullable();
            $table->longText('css')->nullable();
            $table->longText('js')->nullable();
            $table->json('meta')->nullable();
            $table->boolean('is_published')->default(true);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('page_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained()->cascadeOnDelete();
            // 전체 키 (예: portfolio.hero.title)
            $table->string('key', 100)->unique();
            // text, multiline, html
            $table->string('type', 20)->default('text');
            $table->text('default_value')->nullable();
            // null 이면 기본값을 씀
            $table->text('value')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('page_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->longText('source');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 100)->primary();
            $table->json('value')->nullable();
            $table->timestamps();
        });

        Schema::create('chatbot_conversations', function (Blueprint $table) {
            $table->id();
            $table->uuid('session_key')->unique();
            $table->string('ip_address', 45)->nullable();
            $table->unsignedInteger('message_count')->default(0);
            // 대화 후 견적문의로 이어졌는지 (대시보드 전환율)
            $table->boolean('converted')->default(false);
            $table->timestamps();
        });

        Schema::create('chatbot_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chatbot_conversation_id')->constrained()->cascadeOnDelete();
            // user, assistant
            $table->string('role', 20);
            $table->text('content');
            // ai: Claude 응답, rule: 규칙 기반 대체 응답
            $table->string('source', 20)->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chatbot_messages');
        Schema::dropIfExists('chatbot_conversations');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('page_revisions');
        Schema::dropIfExists('page_slots');
        Schema::dropIfExists('pages');
        Schema::dropIfExists('visit_stats');
        Schema::dropIfExists('inquiries');
    }
};
