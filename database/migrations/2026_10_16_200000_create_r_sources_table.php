<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('r_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('r_tittle_id')->constrained('r_tittle')->cascadeOnDelete();
            $table->enum('source', ['instagram', 'tiktok', 'facebook', 'x', 'youtube', 'threads', 'other']);
            $table->string('other_name')->nullable()->comment('Diisi jika source = other');
            $table->string('update')->nullable();
            $table->integer('qty');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('r_sources');
    }
};
