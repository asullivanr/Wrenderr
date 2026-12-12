<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('entries', function (Blueprint $table) {
            $table->id();
            $table->string('kind');
            $table->string('title');
            $table->string('slug');
            $table->longText('markdown');
            $table->text('excerpt')->nullable();
            $table->string('status')->default('draft');
            $table->string('password_hash')->nullable();
            $table->string('category')->nullable();
            $table->string('tags')->nullable();
            $table->boolean('navigation')->default(false);
            $table->boolean('featured')->default(false);
            $table->string('cover')->nullable();
            $table->integer('published')->nullable();
            $table->integer('updated');
            $table->integer('revision')->default(1);
            $table->unique(['kind','slug']);
        });
        Schema::create('entry_slugs', function (Blueprint $table) {
            $table->string('kind');
            $table->string('slug');
            $table->foreignId('entry_id')->constrained('entries');
            $table->primary(['kind','slug']);
        });
        Schema::create('media', function (Blueprint $table) {
            $table->string('token')->primary();
            $table->string('name');
            $table->string('alt');
            $table->string('mime');
            $table->integer('bytes');
            $table->integer('created');
            $table->boolean('removed')->default(false);
        });
        Schema::create('entry_media', function (Blueprint $table) {
            $table->foreignId('entry_id')->constrained('entries');
            $table->string('token');
            $table->foreign('token')->references('token')->on('media');
            $table->primary(['entry_id','token']);
        });
    }
};
