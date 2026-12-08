@php $limit = 20; $rowNum = 0; @endphp
<table class="table history-table mb-0">
    <thead>
        <tr>
            <th style="width: 40px;">#</th>
            <th>Nama Laporan</th>
            <th>Dibuat Oleh</th>
            <th>Tanggal Dibuat</th>
            <th style="width: 120px;">Aksi</th>
        </tr>
    </thead>
    <tbody id="reportTableBody">
        @forelse($reports as $report)
            @php $rowNum++; @endphp
            <tr class="history-row {{ $rowNum > $limit ? 'history-row-hidden' : '' }}"
                data-id="{{ $report->id }}"
                data-name="{{ strtolower($report->name) }}">
                <td class="text-secondary">{{ $rowNum }}</td>
                <td>
                    <span class="fw-medium">{{ $report->name }}</span>
                </td>
                <td class="text-secondary" style="font-size: 0.875rem;">
                    {{ $report->user?->name ?? '-' }}
                </td>
                <td class="text-secondary" style="font-size: 0.85rem;">
                    {{ $report->created_at->translatedFormat('d M Y, H:i') }}
                </td>
                <td>
                    <div class="d-flex gap-1">
                        <a href="{{ route('comp-recap.show', $report->uuid) }}"
                           class="btn-aksi btn-aksi-edit" title="Lihat Detail">
                            <i class="fa-solid fa-eye"></i>
                        </a>
                        <button type="button"
                                class="btn-aksi btn-aksi-hapus btn-konfirmasi-hapus"
                                data-form-id="formHapus-{{ $report->id }}"
                                data-label="{{ $report->name }}"
                                title="Hapus">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                        <form id="formHapus-{{ $report->id }}"
                              action="{{ route('comp-recap.destroy', $report->uuid) }}"
                              method="POST" class="d-none">
                            @csrf
                            @method('DELETE')
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5">
                    <div class="text-center py-5 empty-state">
                        <i class="fa-solid fa-magnifying-glass mb-3 d-block" style="font-size: 3rem; opacity: 0.4;"></i>
                        <h6 class="text-dark mb-1 fw-semibold">Laporan tidak ditemukan</h6>
                        <p class="mb-0" style="font-size: 0.9rem;">Coba gunakan kata kunci yang berbeda.</p>
                    </div>
                </td>
            </tr>
        @endforelse
    </tbody>
</table>
@if($rowNum > $limit)
<button type="button" class="btn-lihat-semua" id="btnLihatSemua">
    <i class="fa-solid fa-chevron-down"></i>
    Lihat Semua ({{ $rowNum }} laporan)
</button>
@endif
