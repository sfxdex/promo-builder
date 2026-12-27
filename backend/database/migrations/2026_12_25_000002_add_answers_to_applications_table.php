<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 신청 폼 추가 질문의 답변. 주소 같은 개인정보가 들어올 수 있어서 암호화해서 저장해요. (Application 모델 casts)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->text('answers')->nullable()->after('utm_source');
        });
    }

    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropColumn('answers');
        });
    }
};
