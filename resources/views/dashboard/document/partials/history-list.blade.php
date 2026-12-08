@php
    $limit = 20;
    $rowNum = 0;
@endphp
<table class="table history-table mb-0">
    <thead>
        <tr>
            <th style="width:40px;">#</th>
            <th>Dokumen dalam Paket</th>
            <th>No. Surat</th>
            <th>Dibuat</th>
            <th style="width:160px;">Aksi</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($bundles as $index => $bundle)
            @if (!$bundle->recomendation && !$bundle->socmed && !$bundle->newspaper)
                @continue
            @endif
            @php
                $bid = 'b-' . $bundle->id;
                $rowNum++;
            @endphp
            <tr class="history-row {{ $rowNum > $limit ? 'history-row-hidden' : '' }}" data-id="{{ $bundle->id }}">
                <td class="text-secondary">{{ $rowNum }}</td>
                <td>
                    <div class="d-flex flex-wrap align-items-center">
                        @if ($bundle->recomendation)
                            <span class="doc-badge doc-badge-rek">
                                <i class="fa-solid fa-file-signature" style="font-size:.7rem;"></i> Rekomendasi
                            </span>
                        @endif
                        @if ($bundle->socmed)
                            <span class="doc-badge doc-badge-med">
                                <i class="fa-solid fa-hashtag" style="font-size:.7rem;"></i> Media Sosial
                            </span>
                        @endif
                        @if ($bundle->newspaper)
                            <span class="doc-badge doc-badge-kor">
                                <i class="fa-solid fa-newspaper" style="font-size:.7rem;"></i> Koran
                            </span>
                        @endif
                        @if (!$bundle->recomendation && !$bundle->socmed && !$bundle->newspaper)
                            <span class="doc-badge doc-badge-none">Kosong</span>
                        @endif
                    </div>
                </td>
                <td>
                    <span class="{{ $bundle->recomendation ? 'fw-medium' : 'text-secondary' }}">
                        {{ $bundle->recomendation?->reference_number ?: '-' }}
                    </span>
                </td>
                <td class="text-secondary" style="font-size:0.85rem;">
                    @if ($bundle->recomendation && $bundle->recomendation->letter_date)
                        {{ $bundle->recomendation->letter_date->translatedFormat('d M Y') }}
                    @else
                        {{ $bundle->created_at->format('d M Y, H:i') }}
                    @endif
                </td>
                <td>
                    <div class="d-flex gap-1">
                        <button type="button" class="btn-aksi btn-aksi-edit" data-bs-toggle="modal"
                            data-bs-target="#modalEdit-{{ $bid }}">
                            <i class="fa-solid fa-file-pen"></i>
                        </button>
                        <button type="button" class="btn-aksi btn-aksi-hapus" data-bs-toggle="modal"
                            data-bs-target="#modalHapus-{{ $bid }}">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                        <button type="button" class="btn-aksi btn-aksi-unduh" data-bs-toggle="modal"
                            data-bs-target="#modalUnduh-{{ $bid }}">
                            <i class="fa-solid fa-download"></i>
                        </button>
                    </div>
                </td>
            </tr>

            <!-- Modal Edit dan buat -->
            <div class="modal fade" id="modalEdit-{{ $bid }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content border-0 shadow" style="border-radius:16px;overflow:hidden;">
                        <div class="modal-header bg-light border-bottom px-4 pt-4 pb-3">
                            <h5 class="modal-title fw-bold text-dark">
                                <i class="fa-solid fa-pen-to-square text-primary me-2"></i>Edit / Buat Dokumen
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body px-4 py-4">
                            <p class="text-secondary mb-4" style="font-size:0.88rem;">
                                Pilih dokumen yang ingin diedit atau dibuat.
                            </p>
                            <div class="d-flex flex-column gap-3">
                                @if ($bundle->recomendation)
                                    <a href="{{ route('documents.recommendation.edit', $bundle->recomendation->uuid) }}"
                                        class="modal-action-item">
                                        <div class="modal-action-icon" style="background-color:#f0fdf4;color:#16a34a;">
                                            <i class="fa-solid fa-file-signature"></i>
                                        </div>
                                        <div>
                                            <div>Edit Surat Rekomendasi</div>
                                            <div style="font-size:0.78rem;color:#64748b;font-weight:400;">
                                                {{ $bundle->recomendation->reference_number }}</div>
                                        </div>
                                        <i class="fa-solid fa-chevron-right ms-auto text-secondary"
                                            style="font-size:0.75rem;"></i>
                                    </a>
                                @else
                                    <a href="{{ route('documents.recommendation') }}?bundle_uuid={{ $bundle->uuid }}"
                                        class="modal-action-item">
                                        <div class="modal-action-icon" style="background-color:#f0fdf4;color:#16a34a;">
                                            <i class="fa-solid fa-file-signature"></i>
                                        </div>
                                        <div>
                                            <div>Buat Surat Rekomendasi</div>
                                            <div style="font-size:0.78rem;color:#94a3b8;font-weight:400;">Belum dibuat
                                            </div>
                                        </div>
                                        <i class="fa-solid fa-chevron-right ms-auto text-secondary"
                                            style="font-size:0.75rem;"></i>
                                    </a>
                                @endif
                                @if ($bundle->socmed)
                                    <a href="{{ route('documents.social-media.edit', $bundle->socmed->uuid) }}"
                                        class="modal-action-item">
                                        <div class="modal-action-icon" style="background-color:#f0f9ff;color:#0284c7;">
                                            <i class="fa-solid fa-hashtag"></i>
                                        </div>
                                        <div>
                                            <div>Edit Lampiran Media Sosial</div>
                                            <div style="font-size:0.78rem;color:#64748b;font-weight:400;">Sudah dibuat
                                            </div>
                                        </div>
                                        <i class="fa-solid fa-chevron-right ms-auto text-secondary"
                                            style="font-size:0.75rem;"></i>
                                    </a>
                                @else
                                    <a href="{{ route('documents.social-media') }}?bundle_uuid={{ $bundle->uuid }}"
                                        class="modal-action-item">
                                        <div class="modal-action-icon" style="background-color:#f0f9ff;color:#0284c7;">
                                            <i class="fa-solid fa-hashtag"></i>
                                        </div>
                                        <div>
                                            <div>Buat Lampiran Media Sosial</div>
                                            <div style="font-size:0.78rem;color:#94a3b8;font-weight:400;">Belum dibuat
                                            </div>
                                        </div>
                                        <i class="fa-solid fa-chevron-right ms-auto text-secondary"
                                            style="font-size:0.75rem;"></i>
                                    </a>
                                @endif
                                @if ($bundle->newspaper)
                                    <a href="{{ route('documents.newspaper.edit', $bundle->newspaper->uuid) }}"
                                        class="modal-action-item">
                                        <div class="modal-action-icon" style="background-color:#fffbeb;color:#d97706;">
                                            <i class="fa-solid fa-newspaper"></i>
                                        </div>
                                        <div>
                                            <div>Edit Lampiran Koran</div>
                                            <div style="font-size:0.78rem;color:#64748b;font-weight:400;">Sudah dibuat
                                            </div>
                                        </div>
                                        <i class="fa-solid fa-chevron-right ms-auto text-secondary"
                                            style="font-size:0.75rem;"></i>
                                    </a>
                                @else
                                    <a href="{{ route('documents.newspaper') }}?bundle_uuid={{ $bundle->uuid }}"
                                        class="modal-action-item">
                                        <div class="modal-action-icon" style="background-color:#fffbeb;color:#d97706;">
                                            <i class="fa-solid fa-newspaper"></i>
                                        </div>
                                        <div>
                                            <div>Buat Lampiran Koran</div>
                                            <div style="font-size:0.78rem;color:#94a3b8;font-weight:400;">Belum dibuat
                                            </div>
                                        </div>
                                        <i class="fa-solid fa-chevron-right ms-auto text-secondary"
                                            style="font-size:0.75rem;"></i>
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Hapus -->
            <div class="modal fade" id="modalHapus-{{ $bid }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content border-0 shadow" style="border-radius:16px;overflow:hidden;">
                        <div class="modal-header bg-light border-bottom px-4 pt-4 pb-3">
                            <h5 class="modal-title fw-bold text-dark">
                                <i class="fa-solid fa-trash text-danger me-2"></i>Hapus Dokumen
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body px-4 py-4">
                            <p class="text-secondary mb-4" style="font-size:0.88rem;">Pilih dokumen yang ingin
                                dihapus. Tindakan tidak dapat dibatalkan.</p>
                            <div class="d-flex flex-column gap-3">
                                @if ($bundle->recomendation)
                                    <button type="button" class="modal-action-item danger btn-konfirmasi-hapus"
                                        data-form-id="formHapus-rek-{{ $bid }}"
                                        data-label="{{ $bundle->recomendation->reference_number ?: 'surat ini' }}"
                                        data-jenis="Surat Rekomendasi">
                                        <div class="modal-action-icon"
                                            style="background-color:#fef2f2;color:#dc2626;">
                                            <i class="fa-solid fa-file-signature"></i>
                                        </div>
                                        <span>Hapus Surat Rekomendasi</span>
                                    </button>
                                    <form id="formHapus-rek-{{ $bid }}"
                                        action="{{ route('documents.recommendation.destroy', $bundle->recomendation->uuid) }}"
                                        method="POST" class="d-none">
                                        @csrf @method('DELETE')
                                    </form>
                                @else
                                    <div class="modal-action-item disabled-item">
                                        <div class="modal-action-icon"
                                            style="background-color:#f1f5f9;color:#94a3b8;">
                                            <i class="fa-solid fa-file-signature"></i>
                                        </div>
                                        <span class="text-secondary">Hapus Surat Rekomendasi</span>
                                        <span class="dev-badge ms-auto">Belum dibuat</span>
                                    </div>
                                @endif
                                @if ($bundle->socmed)
                                    <button type="button" class="modal-action-item danger btn-konfirmasi-hapus"
                                        data-form-id="formHapus-med-{{ $bid }}"
                                        data-label="lampiran media sosial ini" data-jenis="Lampiran Media Sosial">
                                        <div class="modal-action-icon"
                                            style="background-color:#fef2f2;color:#dc2626;">
                                            <i class="fa-solid fa-hashtag"></i>
                                        </div>
                                        <span>Hapus Lampiran Media Sosial</span>
                                    </button>
                                    <form id="formHapus-med-{{ $bid }}"
                                        action="{{ route('documents.social-media.destroy', $bundle->socmed->uuid) }}"
                                        method="POST" class="d-none">
                                        @csrf @method('DELETE')
                                    </form>
                                @else
                                    <div class="modal-action-item disabled-item">
                                        <div class="modal-action-icon"
                                            style="background-color:#f1f5f9;color:#94a3b8;">
                                            <i class="fa-solid fa-hashtag"></i>
                                        </div>
                                        <span class="text-secondary">Hapus Lampiran Media Sosial</span>
                                        <span class="dev-badge ms-auto">Belum dibuat</span>
                                    </div>
                                @endif
                                @if ($bundle->newspaper)
                                    <button type="button" class="modal-action-item danger btn-konfirmasi-hapus"
                                        data-form-id="formHapus-kor-{{ $bid }}"
                                        data-label="lampiran koran ini" data-jenis="Lampiran Koran">
                                        <div class="modal-action-icon"
                                            style="background-color:#fef2f2;color:#dc2626;">
                                            <i class="fa-solid fa-newspaper"></i>
                                        </div>
                                        <span>Hapus Lampiran Koran</span>
                                    </button>
                                    <form id="formHapus-kor-{{ $bid }}"
                                        action="{{ route('documents.newspaper.destroy', $bundle->newspaper->uuid) }}"
                                        method="POST" class="d-none">
                                        @csrf @method('DELETE')
                                    </form>
                                @else
                                    <div class="modal-action-item disabled-item">
                                        <div class="modal-action-icon"
                                            style="background-color:#f1f5f9;color:#94a3b8;">
                                            <i class="fa-solid fa-newspaper"></i>
                                        </div>
                                        <span class="text-secondary">Hapus Lampiran Koran</span>
                                        <span class="dev-badge ms-auto">Belum dibuat</span>
                                    </div>
                                @endif

                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Unduh -->
            <div class="modal fade" id="modalUnduh-{{ $bid }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content border-0 shadow" style="border-radius:16px;overflow:hidden;">
                        <div class="modal-header bg-light border-bottom px-4 pt-4 pb-3">
                            <h5 class="modal-title fw-bold text-dark">
                                <i class="fa-solid fa-download text-success me-2"></i>Unduh Dokumen
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body px-4 py-4">
                            <p class="text-secondary mb-4" style="font-size:0.88rem;">Pilih dokumen yang ingin diunduh
                                dalam format PDF.</p>
                            <div class="d-flex flex-column gap-3">
                                <a href="{{ route('documents.download-all', $bundle->uuid) }}"
                                    class="modal-action-item" target="_blank"
                                    style="background:linear-gradient(135deg,#f0fdf4,#dcfce7);border-color:#86efac;">
                                    <div class="modal-action-icon" style="background-color:#16a34a;color:#fff;">
                                        <i class="fa-solid fa-file-zipper"></i>
                                    </div>
                                    <div>
                                        <div class="fw-semibold">Unduh Surat Siap Jadi</div>
                                        <div style="font-size:0.78rem;color:#15803d;font-weight:400;">Rekomendasi +
                                            Media + Koran dalam 1 PDF</div>
                                    </div>
                                    <i class="fa-solid fa-chevron-right ms-auto text-secondary"
                                        style="font-size:0.75rem;"></i>
                                </a>
                                <hr style="margin:4px 0;border-color:#e2e8f0;">
                                @if ($bundle->recomendation)
                                    <a href="{{ route('documents.recommendation.download-pdf', $bundle->recomendation->uuid) }}"
                                        class="modal-action-item" target="_blank">
                                        <div class="modal-action-icon"
                                            style="background-color:#f0fdf4;color:#16a34a;">
                                            <i class="fa-solid fa-file-pdf"></i>
                                        </div>
                                        <span>Unduh Surat Rekomendasi</span>
                                        <i class="fa-solid fa-chevron-right ms-auto text-secondary"
                                            style="font-size:0.75rem;"></i>
                                    </a>
                                @else
                                    <div class="modal-action-item disabled-item">
                                        <div class="modal-action-icon"
                                            style="background-color:#f1f5f9;color:#94a3b8;">
                                            <i class="fa-solid fa-file-pdf"></i>
                                        </div>
                                        <span class="text-secondary">Unduh Surat Rekomendasi</span>
                                        <span class="dev-badge ms-auto">Belum dibuat</span>
                                    </div>
                                @endif
                                @if ($bundle->socmed)
                                    <a href="{{ route('documents.social-media.download-pdf', $bundle->socmed->uuid) }}"
                                        class="modal-action-item" target="_blank">
                                        <div class="modal-action-icon"
                                            style="background-color:#f0f9ff;color:#0284c7;">
                                            <i class="fa-solid fa-file-pdf"></i>
                                        </div>
                                        <span>Unduh Lampiran Media Sosial</span>
                                        <i class="fa-solid fa-chevron-right ms-auto text-secondary"
                                            style="font-size:0.75rem;"></i>
                                    </a>
                                @else
                                    <div class="modal-action-item disabled-item">
                                        <div class="modal-action-icon"
                                            style="background-color:#f1f5f9;color:#94a3b8;">
                                            <i class="fa-solid fa-file-pdf"></i>
                                        </div>
                                        <span class="text-secondary">Unduh Lampiran Media Sosial</span>
                                        <span class="dev-badge ms-auto">Belum dibuat</span>
                                    </div>
                                @endif
                                @if ($bundle->newspaper)
                                    <a href="{{ route('documents.newspaper.download-pdf', $bundle->newspaper->uuid) }}"
                                        class="modal-action-item" target="_blank">
                                        <div class="modal-action-icon"
                                            style="background-color:#fffbeb;color:#d97706;">
                                            <i class="fa-solid fa-file-pdf"></i>
                                        </div>
                                        <span>Unduh Lampiran Koran</span>
                                        <i class="fa-solid fa-chevron-right ms-auto text-secondary"
                                            style="font-size:0.75rem;"></i>
                                    </a>
                                @else
                                    <div class="modal-action-item disabled-item">
                                        <div class="modal-action-icon"
                                            style="background-color:#f1f5f9;color:#94a3b8;">
                                            <i class="fa-solid fa-file-pdf"></i>
                                        </div>
                                        <span class="text-secondary">Unduh Lampiran Koran</span>
                                        <span class="dev-badge ms-auto">Belum dibuat</span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </tbody>
</table>
@if ($rowNum > $limit)
    <button type="button" class="btn-lihat-semua" id="btnLihatSemua">
        <i class="fa-solid fa-chevron-down"></i>
        Lihat Semua ({{ $rowNum }} paket dokumen)
    </button>
@endif
