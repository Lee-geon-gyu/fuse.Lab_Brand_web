<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 상세 화면의 프로젝트명 (예: 애견카페 쿠무 웹 브랜딩). 비우면 title 을 씀
        Schema::table('portfolios', function (Blueprint $table) {
            $table->string('project_name')->nullable()->after('title');
        });
    }

    public function down(): void
    {
        Schema::table('portfolios', function (Blueprint $table) {
            $table->dropColumn('project_name');
        });
    }
};
