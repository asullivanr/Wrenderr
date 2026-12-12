<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('installation', function (Blueprint $table) {
            $table->integer('scan_minutes')->default(5);
            $table->integer('scanned_at')->default(0);
            $table->integer('expiry_minutes')->default(0);
            $table->boolean('scan_failed')->default(false);
        });
        Schema::create('shares', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('alias')->nullable()->unique();
            $table->string('kind')->default('file');
            $table->string('name');
            $table->text('path')->nullable()->unique();
            $table->string('identity')->nullable();
            $table->string('digest')->nullable();
            $table->string('mime')->nullable();
            $table->bigInteger('bytes')->default(0);
            $table->integer('modified')->nullable();
            $table->boolean('missing')->default(false);
            $table->boolean('pending')->default(false);
            $table->boolean('trashed')->default(false);
            $table->string('visibility')->default('private');
            $table->string('password_hash')->nullable();
            $table->string('delivery')->default('details');
            $table->string('override')->default('inherit');
            $table->integer('expires')->nullable();
            $table->integer('cap')->nullable();
            $table->integer('downloads')->default(0);
            $table->text('description')->nullable();
            $table->text('notes')->nullable();
            $table->string('tags')->nullable();
        });
        Schema::create('members', function (Blueprint $table) {
            $table->foreignId('collection')->constrained('shares');
            $table->foreignId('file')->constrained('shares');
            $table->primary(['collection','file']);
        });
    }
};
