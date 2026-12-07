<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 메인 포트폴리오 슬라이드 왼쪽 위 문구 (줄바꿈으로 여러 줄). 비우면 그 자리는 비워 둠
        Schema::table('portfolios', function (Blueprint $table) {
            $table->text('lead')->nullable()->after('tagline');
        });
    }

    public function down(): void
    {
        Schema::table('portfolios', function (Blueprint $table) {
            $table->dropColumn('lead');
        });
    }
};
