<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained()->cascadeOnDelete();
            $table->string('visitor_id', 64);      // 브라우저에 저장한 랜덤 ID (순방문자 계산용)
            $table->string('utm_source', 100)->nullable();
            $table->string('utm_medium', 100)->nullable();
            $table->string('utm_campaign', 100)->nullable();
            $table->string('referrer', 500)->nullable();
            $table->date('visited_on');
            $table->timestamp('created_at')->nullable();

            $table->index(['page_id', 'visited_on']);
            $table->index(['page_id', 'utm_source']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_visits');
    }
};
