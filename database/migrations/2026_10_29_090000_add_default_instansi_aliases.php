<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pasangan nama instansi yang berbeda antara SP4N LAPOR! dan Aplikasi Tangkar.
 * Nama di daftar isi & BAB III mengikuti LAPOR!; data kedua sistem digabung per instansi.
 * Aman dijalankan ulang (updateOrInsert).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('instansi_aliases')) {
            return;
        }
        $pairs = [
            ['Dinas Pendidikan dan Kebudayaan Kabupaten Karawang', 'DINAS PENDIDIKAN, PEMUDA DAN OLAH RAGA'],
            ['Dinas Pariwisata, Pemuda dan Olah Raga Kabupaten Karawang', 'DINAS PARIWISATA DAN KEBUDAYAAN'],
            ['Badan Perencanaan Pembangunan, Riset dan Inovasi Daerah Kabupaten Karawang', 'BADAN PERENCANAAN PEMBANGUNAN DAERAH'],
        ];
        $now = now();
        foreach ($pairs as [$lapor, $tangkar]) {
            DB::table('instansi_aliases')->updateOrInsert(
                ['lapor_key' => mb_strtolower($lapor, 'UTF-8')],
                [
                    'lapor_name'   => $lapor,
                    'tangkar_key'  => mb_strtolower($tangkar, 'UTF-8'),
                    'tangkar_name' => $tangkar,
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ]
            );
        }
    }

    public function down(): void
    {
        // pemetaan dibiarkan (data pengguna)
    }
};
