
<div class="split-preview">
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom py-2 d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <i class="fa-solid fa-eye text-primary"></i>
                <span class="fw-semibold">Pratinjau Lampiran</span>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="paper-wrap">
                <div id="previewPages"></div>
            </div>
        </div>
    </div>
</div>
<div id="paperMeasure">
    <div class="tbl-title">TABEL ASPIRASI MASYARAKAT DAN TRENDING TOPIK PADA MEDIA SOSIAL</div>
    <div class="tbl-subtitle">
        <span id="prevTanggal">{{ mb_strtoupper(\Carbon\Carbon::now()->translatedFormat('l, d F Y')) }}</span>
    </div>
    <table class="tbl-medsos">
        <tbody>
            <tr>
                <th style="width:20px;">No.</th>
                <th style="width:15%;">Akun Medsos</th>
                <th style="width:90px;">Gambar</th>
                <th>Isi Berita</th>
                <th style="width:20%;">Instansi</th>
            </tr>
            <tbody id="prevMedsosTable">
                <tr>
                    <td class="col-no">1</td>
                    <td class="ph">-</td>
                    <td class="col-img ph">-</td>
                    <td class="col-news ph">-</td>
                    <td class="col-inst ph">-</td>
                </tr>
            </tbody>
        </tbody>
    </table>
</div>
