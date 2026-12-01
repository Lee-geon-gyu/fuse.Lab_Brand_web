<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('boards', function (Blueprint $table) {
            $table->id();
            // 주소에 쓰는 영문 키 (예: notice, faq, portfolio)
            $table->string('key', 50)->unique();
            $table->string('name');
            // list: 글 목록, table: 표, portfolio: 포트폴리오(고정 게시판)
            $table->string('type', 20)->default('list');
            // 표 게시판의 열 정의 [{key, label}]
            $table->json('columns')->nullable();
            // 사이트에 고정으로 쓰여 삭제할 수 없는 게시판
            $table->boolean('is_system')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('board_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->longText('body')->nullable();
            // 표 게시판의 한 행 {열 키: 값}
            $table->json('data')->nullable();
            $table->string('cover_path')->nullable();
            // draft: 임시저장, published: 게시, scheduled: 예약
            $table->string('status', 20)->default('draft')->index();
            $table->boolean('is_pinned')->default(false);
            $table->unsignedInteger('views')->default(0);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('portfolios', function (Blueprint $table) {
            $table->id();
            // portfolio(메인 노출) 또는 portfolio-sub(목록 전용) 게시판
            $table->foreignId('board_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('client')->nullable();
            $table->string('type')->nullable();
            $table->string('period')->nullable();
            // MVP, BRANDING, UI/UX, FRONT, DETAIL 중 여러 개
            $table->json('categories')->nullable();
            $table->json('keywords')->nullable();
            // 상세 화면 큰 워드마크 옆 짧은 문구 (예: coffee & Bakery.)
            $table->string('subtitle')->nullable();
            // 상세 화면 헤드라인 (두 줄, 줄바꿈으로 구분)
            $table->string('headline')->nullable();
            // 상세 화면 이탤릭 한 줄 (예: Brand, web & responsive.)
            $table->string('tagline')->nullable();
            $table->text('overview')->nullable();
            $table->string('site_url')->nullable();
            $table->string('screen_caption')->nullable();
            $table->string('thumbnail_path')->nullable();
            $table->string('hero_path')->nullable();
            $table->string('detail_path')->nullable();
            $table->boolean('is_published')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->morphs('attachable');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('disk', 20)->default('public');
            $table->string('path');
            $table->string('original_name');
            $table->string('mime', 100)->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attachments');
        Schema::dropIfExists('portfolios');
        Schema::dropIfExists('posts');
        Schema::dropIfExists('boards');
    }
};
