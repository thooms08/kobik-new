<?php
/**
 * Skrip untuk membuat data uji tabel Bagian B
 * 
 * Membuat 1 Rekomendasi dengan berbagai skenario:
 * 1. Isu dengan 7 Judul (seperti gambar acuan)
 * 2. Isu dengan 1 Judul dengan teks panjang tanpa spasi
 * 3. Isu dengan URL panjang tanpa judul
 * 4. Isu tanpa Judul Berita
 * 5. Isu dengan banyak Judul + Rekomendasi panjang (uji rowspan melintasi halaman)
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
use Illuminate\Support\Facades\DB;

echo "==========================================\n";
echo "CREATE: Data Uji Tabel Bagian B\n";
echo "==========================================\n\n";

DB::beginTransaction();

try {
    // Buat Rekomendasi
    $recomendation = Recomendation::create([
        'reference_number' => 'TEST-BAGIAN-B-' . date('YmdHis'),
        'domination' => 'isu infrastruktur dan pelayanan publik',
        'conclusion' => "Berdasarkan hasil pemantauan, isu yang memerlukan perhatian segera adalah:\n1. Perbaikan jalan rusak di berbagai wilayah\n2. Peningkatan kualitas pelayanan administrasi kependudukan\n3. Penanganan aduan masyarakat terkait infrastruktur\n\nDiperlukan koordinasi intensif dengan SKPD terkait untuk penanganan segera.",
        'letter_date' => now(),
    ]);
    
    echo "✓ Rekomendasi dibuat: ID {$recomendation->id}\n";
    
    // Buat Dear
    Dear::create([
        'recomendation_id' => $recomendation->id,
        'name' => 'Kepala Dinas Pekerjaan Umum dan Penataan Ruang',
    ]);
    Dear::create([
        'recomendation_id' => $recomendation->id,
        'name' => 'Kepala Dinas Kependudukan dan Pencatatan Sipil',
    ]);
    
    echo "✓ Dear dibuat: 2 penerima\n\n";
    
    // === ISSUE 1: Seperti gambar acuan (7 Judul Berita) ===
    echo "Issue #1: 7 Judul Berita (seperti gambar acuan)...\n";
    $issue1 = Issue::create([
        'recomendation_id' => $recomendation->id,
        'category' => 'Infrastruktur',
        'number_of_complaints' => 150,
    ]);
    
    $judulList = [
        'Warga Keluhkan Jalan Rusak di Kecamatan Telukjambe',
        'Pemkab Karawang Janji Perbaiki Jalan Berlubang',
        'Jalan Raya Kosambi Dinilai Berbahaya bagi Pengendara',
        'Masyarakat Minta Percepatan Perbaikan Infrastruktur',
        'Dinas PUPR Anggarkan Dana Perbaikan Jalan Tahun Ini',
        'Keluhan Jalan Rusak Terus Meningkat di Karawang',
        'Pemkab Prioritaskan Perbaikan Jalan di Daerah Terpencil',
    ];
    
    foreach ($judulList as $judul) {
        $tittle = RTittle::create([
            'issue_id' => $issue1->id,
            'long_tittle' => $judul,
            'source' => 'https://example.com/berita/' . str_replace(' ', '-', strtolower($judul)),
            'tanggal' => now(),
        ]);
        
        RSource::create([
            'r_tittle_id' => $tittle->id,
            'display_label' => 'Radar Karawang',
        ]);
    }
    
    RInstation::create(['issue_id' => $issue1->id, 'name' => 'Dinas Pekerjaan Umum dan Penataan Ruang']);
    RInstation::create(['issue_id' => $issue1->id, 'name' => 'Dinas Perhubungan']);
    
    RComunication::create([
        'recomendation_id' => $recomendation->id,
        'issue_id' => $issue1->id,
        'content' => 'Koordinasi dengan Dinas PUPR untuk segera melakukan survey lokasi jalan rusak dan menyusun prioritas perbaikan.',
    ]);
    RComunication::create([
        'recomendation_id' => $recomendation->id,
        'issue_id' => $issue1->id,
        'content' => 'Mempublikasikan progress perbaikan jalan melalui media sosial resmi untuk meningkatkan transparansi.',
    ]);
    
    echo "  ✓ 7 Judul, 2 Instansi, 2 Rekomendasi\n\n";
    
    // === ISSUE 2: Teks panjang tanpa spasi ===
    echo "Issue #2: Teks panjang tanpa spasi (uji word-break)...\n";
    $issue2 = Issue::create([
        'recomendation_id' => $recomendation->id,
        'category' => 'Administrasi Kependudukan',
        'number_of_complaints' => 85,
    ]);
    
    $longText = 'LoremIpsumDolorSitAmetConsecteturAdipiscingElitSedDoEiusmodTemporIncididuntUtLaboreEtDoloreMagnaAliquaUtEnimAdMinimVeniamQuisNostrudExercitationUllamcoLaborisNisiUtAliquipExEaCommodoConsequat';
    
    $tittle2 = RTittle::create([
        'issue_id' => $issue2->id,
        'long_tittle' => $longText,
        'source' => 'https://example.com/berita/panjang',
        'tanggal' => now(),
    ]);
    
    RSource::create([
        'r_tittle_id' => $tittle2->id,
        'display_label' => 'Karawang News',
    ]);
    
    RTittle::create([
        'issue_id' => $issue2->id,
        'long_tittle' => 'Pelayanan Disdukcapil Dinilai Lambat',
        'source' => 'https://example.com/berita/lambat',
        'tanggal' => now(),
    ]);
    
    RInstation::create(['issue_id' => $issue2->id, 'name' => 'Dinas Kependudukan dan Pencatatan Sipil']);
    
    RComunication::create([
        'recomendation_id' => $recomendation->id,
        'issue_id' => $issue2->id,
        'content' => 'Evaluasi SOP pelayanan dan menambah petugas di loket pendaftaran untuk mempercepat proses.',
    ]);
    
    echo "  ✓ 1 Judul panjang + 1 Judul normal, 1 Instansi, 1 Rekomendasi\n\n";
    
    // === ISSUE 3: URL panjang tanpa judul ===
    echo "Issue #3: URL panjang tanpa judul...\n";
    $issue3 = Issue::create([
        'recomendation_id' => $recomendation->id,
        'category' => 'Kebersihan',
        'number_of_complaints' => 42,
    ]);
    
    $longUrl = 'https://very-long-domain-name-example-for-testing-word-wrap-functionality.ngrok-free.dev/article/very-long-path-name-with-many-segments/2024/12/02/testing-url-wrapping-in-pdf-table-cell-with-fixed-width-column';
    
    RTittle::create([
        'issue_id' => $issue3->id,
        'long_tittle' => '',
        'source' => $longUrl,
        'tanggal' => now(),
    ]);
    
    RInstation::create(['issue_id' => $issue3->id, 'name' => 'Dinas Lingkungan Hidup']);
    
    RComunication::create([
        'recomendation_id' => $recomendation->id,
        'issue_id' => $issue3->id,
        'content' => 'Meningkatkan frekuensi pengangkutan sampah di area yang sering dikeluhkan.',
    ]);
    
    echo "  ✓ 1 URL panjang tanpa judul, 1 Instansi, 1 Rekomendasi\n\n";
    
    // === ISSUE 4: Tanpa Judul Berita ===
    echo "Issue #4: Tanpa Judul Berita...\n";
    $issue4 = Issue::create([
        'recomendation_id' => $recomendation->id,
        'category' => 'Kesehatan',
        'number_of_complaints' => 20,
    ]);
    
    RInstation::create(['issue_id' => $issue4->id, 'name' => 'Dinas Kesehatan']);
    
    RComunication::create([
        'recomendation_id' => $recomendation->id,
        'issue_id' => $issue4->id,
        'content' => 'Melakukan sosialisasi program kesehatan gratis melalui media sosial.',
    ]);
    
    echo "  ✓ 0 Judul, 1 Instansi, 1 Rekomendasi\n\n";
    
    // === ISSUE 5: Banyak Judul + Rekomendasi panjang (uji rowspan melintasi halaman) ===
    echo "Issue #5: Banyak Judul + Rekomendasi panjang (uji rowspan lintas halaman)...\n";
    $issue5 = Issue::create([
        'recomendation_id' => $recomendation->id,
        'category' => 'Pendidikan',
        'number_of_complaints' => 200,
    ]);
    
    for ($i = 1; $i <= 15; $i++) {
        $tittle = RTittle::create([
            'issue_id' => $issue5->id,
            'long_tittle' => "Berita Pendidikan #{$i}: Keluhan Fasilitas Sekolah di Berbagai Kecamatan",
            'source' => "https://example.com/berita/pendidikan-{$i}",
            'tanggal' => now(),
        ]);
        
        RSource::create([
            'r_tittle_id' => $tittle->id,
            'display_label' => 'Media Pendidikan',
        ]);
    }
    
    RInstation::create(['issue_id' => $issue5->id, 'name' => 'Dinas Pendidikan']);
    RInstation::create(['issue_id' => $issue5->id, 'name' => 'Dinas Pekerjaan Umum']);
    RInstation::create(['issue_id' => $issue5->id, 'name' => 'Bagian Pembangunan']);
    
    $longRekomen = "Melakukan survey menyeluruh terhadap kondisi fasilitas sekolah di seluruh kecamatan.\n\n";
    $longRekomen .= "Menyusun prioritas perbaikan berdasarkan tingkat urgensi dan ketersediaan anggaran.\n\n";
    $longRekomen .= "Berkoordinasi dengan Dinas PUPR untuk perbaikan struktural yang memerlukan penanganan khusus.\n\n";
    $longRekomen .= "Mempublikasikan jadwal dan progress perbaikan secara berkala melalui website resmi dan media sosial.";
    
    RComunication::create([
        'recomendation_id' => $recomendation->id,
        'issue_id' => $issue5->id,
        'content' => $longRekomen,
    ]);
    RComunication::create([
        'recomendation_id' => $recomendation->id,
        'issue_id' => $issue5->id,
        'content' => "Mengadakan pertemuan dengan komite sekolah untuk menampung aspirasi dan masukan terkait prioritas perbaikan.\n\nMembentuk tim monitoring untuk memastikan pelaksanaan perbaikan sesuai dengan jadwal yang telah ditetapkan.",
    ]);
    RComunication::create([
        'recomendation_id' => $recomendation->id,
        'issue_id' => $issue5->id,
        'content' => "Meningkatkan partisipasi orang tua dan masyarakat dalam program perbaikan sekolah melalui dana CSR atau gotong royong.",
    ]);
    
    echo "  ✓ 15 Judul, 3 Instansi, 3 Rekomendasi panjang\n\n";
    
    DB::commit();
    
    echo "==========================================\n";
    echo "✓ DATA UJI BERHASIL DIBUAT\n";
    echo "==========================================\n";
    echo "Rekomendasi ID: {$recomendation->id}\n";
    echo "Nomor Surat: {$recomendation->reference_number}\n";
    echo "Total Issues: 5\n\n";
    
    echo "URL Download PDF:\n";
    echo "http://localhost:8080/dashboard/document/recommendation/{$recomendation->id}/download-pdf\n\n";
    
    echo "Verifikasi yang perlu dilakukan:\n";
    echo "1. Issue #1: Garis vertikal menerus pada 7 baris\n";
    echo "2. Issue #2: Teks panjang terbungkus tanpa mengubah lebar kolom\n";
    echo "3. Issue #3: URL panjang terbungkus di dalam sel\n";
    echo "4. Issue #4: Tampil dengan \"-\" pada kolom Judul & Sumber\n";
    echo "5. Issue #5: Rowspan bekerja dengan baik melintasi halaman\n";
    
} catch (\Exception $e) {
    DB::rollBack();
    echo "\n✗ ERROR: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}
