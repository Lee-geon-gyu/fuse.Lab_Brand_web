<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('page_revisions', function (Blueprint $table) {
            // 소스 백업이 어느 Blade 파일의 것인지 (뷰 폴더 기준 경로, 예: site/home/hero.blade.php)
            $table->string('file')->nullable()->after('user_id');
            $table->index(['page_id', 'file']);
        });
    }

    public function down(): void
    {
        Schema::table('page_revisions', function (Blueprint $table) {
            $table->dropIndex(['page_id', 'file']);
            $table->dropColumn('file');
        });
    }
};
