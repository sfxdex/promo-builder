<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained()->cascadeOnDelete();
            $table->string('name', 50);
            $table->text('phone');                 // 암호화해서 저장
            $table->string('phone_hash', 64);      // 중복 신청 확인용 (복호화 없이 비교)
            $table->string('utm_source', 100)->nullable();
            $table->dateTime('agreed_at');         // 개인정보 수집 동의 시각
            $table->timestamps();

            $table->unique(['page_id', 'phone_hash']);
            $table->index(['page_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};
