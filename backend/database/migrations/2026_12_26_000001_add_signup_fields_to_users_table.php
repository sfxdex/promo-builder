<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** name 을 nickname 으로 바꾸고, 최고관리자 구분(is_admin)과 가입 IP 를 추가해요. (docs/policies/01-signup.md) */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('nickname', 20)->nullable()->after('id');
            $table->boolean('is_admin')->default(false)->after('password');
            $table->string('registered_ip', 45)->nullable()->after('is_admin');
        });

        // 기존 계정의 이름을 닉네임으로 옮겨요.
        DB::table('users')->update(['nickname' => DB::raw('substr(name, 1, 20)')]);

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('name');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('nickname', 20)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('name')->nullable()->after('id');
        });

        DB::table('users')->update(['name' => DB::raw('nickname')]);

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['nickname', 'is_admin', 'registered_ip']);
        });
    }
};
