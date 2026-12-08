<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // 'create' | 'edit' | 'delete'
            $table->string('action', 20);
            // 'rekomendasi' | 'medsos' | 'koran'
            $table->string('document_type', 50);
            // Nomor surat / nama akun medsos / nama media koran
            $table->string('document_label')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
