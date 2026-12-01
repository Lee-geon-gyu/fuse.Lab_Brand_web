<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            // 글 위에 작게 붙는 문구 (예: Brand Website · 2026)
            $table->string('subtitle')->nullable()->after('title');
            // 이 글과 이어 보여 줄 포트폴리오
            $table->foreignId('portfolio_id')->nullable()->after('subtitle')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('portfolio_id');
            $table->dropColumn('subtitle');
        });
    }
};
