<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * GitHub only returns an email when the account has a primary *verified*
     * address; otherwise Socialite gives null and the NOT NULL column made the
     * OAuth callback 500. Login is by provider + provider_id, so email is just
     * display info and can be absent. The unique index stays (NULLs don't clash).
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable(false)->change();
        });
    }
};
