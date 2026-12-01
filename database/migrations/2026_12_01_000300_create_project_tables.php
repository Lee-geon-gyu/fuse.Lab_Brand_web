<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            // 현재 단계 (1~7, App\Enums\ProjectStep)
            $table->unsignedTinyInteger('current_step')->default(1);
            $table->unsignedTinyInteger('progress')->default(0);
            // active: 진행 중, done: 완료, paused: 보류
            $table->string('status', 20)->default('active')->index();
            $table->date('kickoff_on')->nullable();
            $table->date('opens_on')->nullable();
            $table->unsignedBigInteger('estimate_amount')->default(0);
            $table->string('estimate_note')->nullable();
            $table->string('staging_url')->nullable();
            $table->string('site_url')->nullable();
            $table->date('maintenance_starts_on')->nullable();
            $table->date('maintenance_ends_on')->nullable();
            $table->timestamps();
        });

        Schema::create('project_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('step_no');
            // upcoming, current, done
            $table->string('status', 20)->default('upcoming');
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->date('completed_on')->nullable();
            $table->timestamps();
            $table->unique(['project_id', 'step_no']);
        });

        Schema::create('project_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('step_no');
            $table->string('title');
            $table->text('body')->nullable();
            $table->timestamps();
        });

        Schema::create('project_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('step_no')->nullable();
            $table->string('title');
            // 표시용 형식 (Figma, PDF, XLSX …)
            $table->string('kind', 20)->nullable();
            // 업로드 파일 또는 외부 링크 중 하나
            $table->string('path')->nullable();
            $table->string('url')->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->timestamps();
        });

        Schema::create('project_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->unsignedBigInteger('amount');
            // pending, paid
            $table->string('status', 20)->default('pending');
            $table->string('due_note')->nullable();
            $table->date('paid_on')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // 고객 확인 요청 한 건 (A 문서 확인, B 화면 리뷰, C 최종 검수)
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('step_no');
            // document, design, final
            $table->string('kind', 20);
            $table->string('title');
            $table->string('version', 20)->default('v1');
            // pending, approved, changes_requested, signed
            $table->string('status', 20)->default('pending')->index();
            $table->date('due_on')->nullable();
            $table->text('overall_comment')->nullable();
            // STEP 01 동의 및 서명
            $table->string('signature_path')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 문서의 목차 한 장 또는 화면 리뷰의 화면 하나
        Schema::create('review_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('review_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('image_path')->nullable();
            $table->longText('content')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('review_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('review_id')->constrained()->cascadeOnDelete();
            $table->foreignId('review_page_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // 화면 위 핀 위치 (0~100 %)
            $table->decimal('pos_x', 6, 3)->nullable();
            $table->decimal('pos_y', 6, 3)->nullable();
            $table->text('body');
            // draft: 작성 중, sent: 보냄, resolved: 반영 완료
            $table->string('status', 20)->default('draft');
            $table->timestamps();
        });

        Schema::create('checklist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('review_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->timestamp('checked_at')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('issue_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('review_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('device', 20)->nullable();
            $table->string('page')->nullable();
            $table->text('body')->nullable();
            // received, in_progress, done
            $table->string('status', 20)->default('received');
            $table->timestamps();
        });

        Schema::create('maintenance_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            // design, bug, content, etc
            $table->json('types');
            $table->string('page_url');
            $table->text('body');
            // received, in_progress, done
            $table->string('status', 20)->default('received');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['maintenance_requests', 'issue_reports', 'checklist_items', 'review_comments', 'review_pages', 'reviews', 'project_payments', 'project_files', 'project_updates', 'project_steps', 'projects'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
