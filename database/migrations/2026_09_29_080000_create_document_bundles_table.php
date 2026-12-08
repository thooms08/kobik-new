<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_bundles', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('recomendation_id')->nullable()->constrained('recomendations')->nullOnDelete();
            $table->foreignId('socmed_id')->nullable()->constrained('socmeds')->nullOnDelete();
            $table->foreignId('newspaper_id')->nullable()->constrained('newspapers')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_bundles');
    }
};
