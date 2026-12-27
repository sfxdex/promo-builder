<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 신청 처리 상태(대기/확정/취소)와 관리자 메모.
 * 메모에는 고객 정보가 들어갈 수 있어서 암호화해서 저장해요. (Application 모델 casts)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->string('status', 20)->default('pending')->after('answers');
            $table->text('memo')->nullable()->after('status');

            $table->index(['page_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropIndex(['page_id', 'status']);
            $table->dropColumn(['status', 'memo']);
        });
    }
};
