<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('r_comunications', function (Blueprint $table) {
            // Tambah issue_id nullable (agar data lama tidak rusak)
            $table->foreignId('issue_id')
                  ->nullable()
                  ->after('recomendation_id')
                  ->constrained('issues')
                  ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('r_comunications', function (Blueprint $table) {
            $table->dropForeign(['issue_id']);
            $table->dropColumn('issue_id');
        });
    }
};
