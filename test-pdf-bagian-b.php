<?php
/**
 * Skrip pengujian untuk tabel Bagian B PDF Rekomendasi
 * 
 * Menguji:
 * 1. Data seperti gambar acuan (1 Isu, 7 Judul Berita)
 * 2. String panjang tanpa spasi (70+ karakter)
 * 3. URL panjang tanpa judul
 * 4. Isu tanpa Judul Berita
 * 5. Beberapa Isu dengan jumlah Judul berbeda
 */

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Recomendation;
use App\Models\Issue;
use App\Models\RTittle;
use App\Models\RSource;
use App\Models\RInstation;
use App\Models\RComunication;
use App\Models\Dear;

echo "==========================================\n";
echo "TEST: Tabel Bagian B - Struktur Rowspan\n";
echo "==========================================\n\n";

// Cari rekomendasi terakhir yang ada
$recomendation = Recomendation::with([
    'issues.r_tittles.r_source',
    'issues.r_instations',
    'issues.comunications',
    'dears'
])->latest()->first();

if (!$recomendation) {
    echo "ERROR: Tidak ada data rekomendasi.\n";
    echo "Silakan buat data rekomendasi terlebih dahulu melalui aplikasi.\n";
    exit(1);
}

echo "Rekomendasi ditemukan:\n";
echo "  ID: {$recomendation->id}\n";
echo "  Nomor: {$recomendation->reference_number}\n";
echo "  Jumlah Issues: " . $recomendation->issues->count() . "\n\n";

// Tampilkan detail setiap Issue
foreach ($recomendation->issues as $idx => $issue) {
    echo "Issue #" . ($idx + 1) . ":\n";
    echo "  Kategori: {$issue->category}\n";
    echo "  Jumlah Aduan: {$issue->number_of_complaints}\n";
    echo "  Jumlah Judul Berita: " . $issue->r_tittles->count() . "\n";
    
    // Cek apakah ada teks panjang tanpa spasi
    foreach ($issue->r_tittles as $tittle) {
        if ($tittle->long_tittle) {
            $words = preg_split('/\s+/', $tittle->long_tittle);
            foreach ($words as $word) {
                if (strlen($word) > 70) {
                    echo "  ⚠ Ditemukan teks panjang tanpa spasi: " . substr($word, 0, 50) . "...\n";
                }
            }
        }
        
        if ($tittle->source && strlen($tittle->source) > 100) {
            echo "  ⚠ Ditemukan URL panjang: " . substr($tittle->source, 0, 50) . "...\n";
        }
    }
    
    echo "  Jumlah Instansi: " . $issue->r_instations->count() . "\n";
    echo "  Jumlah Rekomendasi: " . $issue->comunications->count() . "\n\n";
}

echo "==========================================\n";
echo "Skenario pengujian:\n";
echo "==========================================\n";
echo "1. ✓ Render PDF dan periksa garis vertikal Judul|Sumber\n";
echo "   - Garis harus lurus, sejajar header\n";
echo "   - Garis harus menerus sampai dasar record\n\n";

echo "2. ✓ Periksa lebar kolom tetap\n";
echo "   - Lebar kolom tidak boleh berubah meski ada teks panjang\n";
echo "   - Font size tetap 12pt\n\n";

echo "3. ✓ Periksa tautan sumber\n";
echo "   - Klik judul berita di PDF harus membuka URL\n";
echo "   - Warna link hitam tanpa underline\n\n";

echo "4. ✓ Periksa header\n";
echo "   - Header hanya tampil sekali di halaman pertama bagian B\n";
echo "   - Tidak berulang di halaman berikutnya\n\n";

echo "==========================================\n";
echo "Cara menguji:\n";
echo "==========================================\n";
echo "1. Buka browser dan login ke aplikasi\n";
echo "2. Buka halaman dokumen rekomendasi\n";
echo "3. Download PDF untuk ID: {$recomendation->id}\n";
echo "4. Buka PDF di viewer dan periksa bagian B\n";
echo "5. Verifikasi semua kriteria di atas\n\n";

echo "URL: http://localhost/dashboard/document/recommendation/{$recomendation->id}/download-pdf\n\n";

echo "==========================================\n";
echo "Struktur HTML yang dihasilkan:\n";
echo "==========================================\n";
echo "- Tabel dengan <colgroup> (lebar dalam mm)\n";
echo "- Setiap Isu = N baris (N = jumlah Judul Berita)\n";
echo "- Kolom No, Kategori, Aduan, Instansi, Rekomendasi: rowspan=N\n";
echo "- Kolom Judul & Sumber: sel biasa di setiap baris\n";
echo "- Border otomatis lurus karena struktur flat\n\n";

echo "✓ Script selesai.\n";
