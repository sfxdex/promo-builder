<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 카카오톡, 페이스북 등에 공개 페이지 링크를 공유할 때 보이는 설명과 썸네일 이미지.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->string('og_description', 200)->nullable()->after('variables');
            $table->string('og_image', 500)->nullable()->after('og_description');
        });
    }

    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->dropColumn(['og_description', 'og_image']);
        });
    }
};
