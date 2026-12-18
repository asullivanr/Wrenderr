<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('backup_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('frequency');
            $table->text('components');
            $table->integer('keep');
            $table->text('archives')->default('[]');
            $table->integer('next_run');
            $table->integer('last_success')->nullable();
            $table->boolean('failed')->default(false);
        });
    }
};
