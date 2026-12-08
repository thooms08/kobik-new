<?php

use App\Services\CompRecap\TextHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Instansi yang namanya berubah (Disdikpora->Disdikbud, Disparbud->Disparpora, Bappeda->Bapperida) kini ditangani
 * langsung oleh aturan perubahan nama di kode (nama lama dan baru digabung otomatis). Pemetaan manual lama untuk
 * ketiganya dihapus karena bisa bertabrakan, termasuk pemetaan keliru yang pernah tersimpan dari saran otomatis.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('instansi_aliases')) {
            return;
        }
        $ids = [];
        foreach (DB::table('instansi_aliases')->get(['id', 'lapor_name', 'tangkar_name']) as $row) {
            if (TextHelper::isRenameFamily((string) $row->lapor_name)
                || TextHelper::isRenameFamily((string) ($row->tangkar_name ?? ''))) {
                $ids[] = $row->id;
            }
        }
        if ($ids) {
            DB::table('instansi_aliases')->whereIn('id', $ids)->delete();
        }
    }

    public function down(): void
    {
        // tidak ada yang perlu dikembalikan
    }
};
