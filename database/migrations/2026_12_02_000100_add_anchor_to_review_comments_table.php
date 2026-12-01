<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 문서 확인: 의견이 붙은 문단 번호(anchor)와 고객이 선택한 문장(quote)
        Schema::table('review_comments', function (Blueprint $table) {
            $table->string('anchor', 20)->nullable()->after('pos_y');
            $table->string('quote', 500)->nullable()->after('anchor');
        });
    }

    public function down(): void
    {
        Schema::table('review_comments', function (Blueprint $table) {
            $table->dropColumn(['anchor', 'quote']);
        });
    }
};
