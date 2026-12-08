<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            if (!Schema::hasColumn('reports', 'bulan')) {
                $table->unsignedTinyInteger('bulan')->nullable()->after('name');
            }
            if (!Schema::hasColumn('reports', 'tahun')) {
                $table->string('tahun', 4)->nullable()->after('bulan');
            }
            if (!Schema::hasColumn('reports', 'nama_ttd')) {
                $table->string('nama_ttd', 120)->nullable()->after('tahun');
            }
            if (!Schema::hasColumn('reports', 'nip_ttd')) {
                $table->string('nip_ttd', 30)->nullable()->after('nama_ttd');
            }
            if (!Schema::hasColumn('reports', 'pangkat')) {
                $table->string('pangkat', 80)->nullable()->after('nip_ttd');
            }
            if (!Schema::hasColumn('reports', 'bulan_ttd')) {
                $table->string('bulan_ttd', 40)->nullable()->after('pangkat');
            }
            if (!Schema::hasColumn('reports', 'mapping')) {
                $table->json('mapping')->nullable()->after('bulan_ttd');
            }
        });

        Schema::table('drop_excel', function (Blueprint $table) {
            if (!Schema::hasColumn('drop_excel', 'file_rekap_tangkar')) {
                $table->string('file_rekap_tangkar')->nullable()->after('file_tangkar');
            }
            if (!Schema::hasColumn('drop_excel', 'file_rekap_lapor')) {
                $table->string('file_rekap_lapor')->nullable()->after('file_lapor');
            }
            if (!Schema::hasColumn('drop_excel', 'files_meta')) {
                $table->json('files_meta')->nullable()->after('file_rekap_lapor');
            }
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $cols = array_filter(
                ['bulan', 'tahun', 'nama_ttd', 'nip_ttd', 'pangkat', 'bulan_ttd', 'mapping'],
                fn ($c) => Schema::hasColumn('reports', $c)
            );
            if ($cols) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('drop_excel', function (Blueprint $table) {
            $cols = array_filter(
                ['file_rekap_tangkar', 'file_rekap_lapor', 'files_meta'],
                fn ($c) => Schema::hasColumn('drop_excel', $c)
            );
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
