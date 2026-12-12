<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('installation', function (Blueprint $table) {
            $table->integer('failures')->default(0);
            $table->integer('retry_at')->default(0);
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        // A concurrent request can rewrite Laravel session data after logout.
        // Keep authorization separate so such a write cannot restore access.
        Schema::create('owner_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('digest')->unique();
            $table->string('device');
            $table->integer('started');
            $table->integer('seen');
        });
    }
};
