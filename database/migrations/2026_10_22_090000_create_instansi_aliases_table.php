<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('instansi_aliases', function (Blueprint $table) {
            $table->id();
            $table->string('lapor_key')->unique();
            $table->string('lapor_name');
            $table->string('tangkar_key')->nullable();
            $table->string('tangkar_name')->nullable();
            $table->timestamps();
        });

        // Pemetaan awal (berdasarkan Laporan Agustus 2025) untuk nama yang berbeda antar-sistem.
        $seed = [
            ['Dinas Ketenagakerjaan Dan Transmigrasi Kabupaten Karawang', 'DINAS TENAGA KERJA DAN TRANSMIGRASI'],
            ['Badan Perencanaan Pembangunan, Riset dan Inovasi Daerah Kabupaten Karawang', 'BADAN PERENCANAAN PEMBANGUNAN DAERAH'],
            ['Dinas Perindustrian, Perdagangan, Koperasi dan Usaha Kecil Menengah Kabupaten Karawang', 'DINAS PERINDUSTRIAN DAN PERDAGANGAN'],
            ['Kecamatan Kotabaru Kabupaten Karawang', 'KECAMATAN KOTA BARU'],
            ['Dinas Pariwisata, Pemuda dan Olah Raga Kabupaten Karawang', 'DINAS PARIWISATA DAN KEBUDAYAAN'],
        ];
        $now = now();
        foreach ($seed as [$lapor, $tangkar]) {
            DB::table('instansi_aliases')->insert([
                'lapor_key'    => mb_strtolower($lapor, 'UTF-8'),
                'lapor_name'   => $lapor,
                'tangkar_key'  => mb_strtolower($tangkar, 'UTF-8'),
                'tangkar_name' => $tangkar,
                'created_at'   => $now,
                'updated_at'   => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('instansi_aliases');
    }
};
