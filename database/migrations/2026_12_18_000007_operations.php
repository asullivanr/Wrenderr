<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('installation', function (Blueprint $table) {
            $table->integer('activity_days')->default(90);
            $table->integer('analytics_days')->default(30);
            foreach (['scheduler_at','worker_at','backup_at','checked_at','attempted_at'] as $field) {
                $table->integer($field)->default(0);
            }
            $table->string('repository')->nullable();
            $table->string('channel')->default('stable');
            $table->string('pinned')->nullable();
            $table->integer('check_hours')->default(168);
            $table->string('available')->nullable();
            $table->string('check_error')->nullable();
        });
        Schema::create('activity', function (Blueprint $table) {
            $table->id();
            $table->integer('occurred')->index();
            $table->string('event');
        });
        Schema::create('analytics', function (Blueprint $table) {
            $table->integer('day')->primary();
            foreach (['home','blog','post','page','downloads','bytes'] as $field) {
                $table->bigInteger($field)->default(0);
            }
        });
        Schema::create('expirations', function (Blueprint $table) {
            $table->foreignId('share_id')->primary()->constrained('shares')->cascadeOnDelete();
            $table->integer('expires');
        });
    }
};
