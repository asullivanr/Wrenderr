<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('installation', function (Blueprint $table) {
            $table->integer('id')->primary();
            $table->string('fingerprint');
            $table->string('site_name')->nullable();
            $table->text('url')->nullable();
            $table->string('timezone')->nullable();
            $table->string('homepage')->nullable();
            $table->string('password_hash')->nullable();
        });
        DB::table('installation')->insert(['id' => 1, 'fingerprint' => hash_file('sha256', '/config/app.key')]);

        Schema::create('jobs', function (Blueprint $table) {
            $table->id();
            $table->string('queue')->index();
            $table->longText('payload');
            $table->unsignedTinyInteger('attempts');
            $table->unsignedInteger('reserved_at')->nullable();
            $table->unsignedInteger('available_at');
            $table->unsignedInteger('created_at');
        });
    }
};
