<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('socmeds', function (Blueprint $table) {
            $table->uuid('group_uuid')->nullable()->after('uuid')->index();
        });
    }

    public function down(): void
    {
        Schema::table('socmeds', function (Blueprint $table) {
            $table->dropColumn('group_uuid');
        });
    }
};
