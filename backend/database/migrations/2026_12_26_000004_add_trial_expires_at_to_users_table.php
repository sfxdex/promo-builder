<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** 체험판 계정 표시. 값이 있으면 체험판이고, 이 시각이 지나면 지워요. (docs/policies/05-trial-mode.md) */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('trial_expires_at')->nullable()->index()->after('registered_ip');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['trial_expires_at']);
            $table->dropColumn('trial_expires_at');
        });
    }
};
