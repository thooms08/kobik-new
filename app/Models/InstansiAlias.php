<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Pemetaan nama instansi SP4N LAPOR! → nama instansi Aplikasi Tangkar.
 * Kunci memakai TextHelper::normKey (huruf kecil, tanpa sufiks angka).
 * tangkar_key NULL = sengaja tidak dimasukkan ke BAB III.
 */
class InstansiAlias extends Model
{
    protected $table = 'instansi_aliases';

    protected $fillable = ['lapor_key', 'lapor_name', 'tangkar_key', 'tangkar_name'];
}
