<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('status', 20)->default('draft'); // draft, published
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            // 텍스트에서 {기간} 처럼 불러 쓰는 값들. [{"key":"기간","value":"1/1 ~ 1/31"}]
            $table->json('variables')->nullable();
            // 발행 버튼을 누른 순간의 페이지 내용. 공개 페이지는 이걸로 그려요.
            $table->json('published_snapshot')->nullable();
            $table->dateTime('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};
