@if ($logs->isEmpty())
    <div class="empty-state">
        <i class="fa-solid fa-clock-rotate-left"></i>
        <div class="fw-semibold mb-1" style="font-size:1rem;color:#475569;">Belum ada aktivitas</div>
        <div style="font-size:0.85rem;">Belum ada aktivitas yang tercatat pada rentang waktu ini.</div>
    </div>
@else
    <div class="table-responsive">
        <table class="table track-table mb-0">
            <thead>
                <tr>
                    <th style="width:44px;">#</th>
                    <th>Staff</th>
                    <th>Aksi</th>
                    <th>Dokumen</th>
                    <th>Label / Identitas</th>
                    <th>Waktu</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($logs as $index => $log)
                    <tr>
                        {{-- Nomor urut global berdasarkan paginasi --}}
                        <td class="text-secondary" style="font-size:0.82rem;">
                            {{ ($logs->currentPage() - 1) * $logs->perPage() + $index + 1 }}
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="staff-avatar">
                                    {{ strtoupper(substr($log->user?->name ?? '?', 0, 1)) }}
                                </div>
                                <div>
                                    <div class="fw-semibold" style="font-size:0.88rem;line-height:1.3;">
                                        {{ $log->user?->name ?? '(akun dihapus)' }}
                                    </div>
                                    <div class="text-muted" style="font-size:0.76rem;">
                                        {{ $log->user?->username ?? '-' }}
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td>
                            @if ($log->action === 'create')
                                <span class="badge-action badge-create">
                                    <i class="fa-solid fa-plus" style="font-size:.65rem;"></i> Membuat
                                </span>
                            @elseif($log->action === 'edit')
                                <span class="badge-action badge-edit">
                                    <i class="fa-solid fa-pen" style="font-size:.65rem;"></i> Mengedit
                                </span>
                            @else
                                <span class="badge-action badge-delete">
                                    <i class="fa-solid fa-trash" style="font-size:.65rem;"></i> Menghapus
                                </span>
                            @endif
                        </td>
                        <td>
                            @if ($log->document_type === 'rekomendasi')
                                <span class="badge-doc badge-rek">
                                    <i class="fa-solid fa-file-signature" style="font-size:.65rem;"></i>
                                    Surat Rekomendasi
                                </span>
                            @elseif($log->document_type === 'medsos')
                                <span class="badge-doc badge-med">
                                    <i class="fa-solid fa-hashtag" style="font-size:.65rem;"></i>
                                    Media Sosial
                                </span>
                            @else
                                <span class="badge-doc badge-kor">
                                    <i class="fa-solid fa-newspaper" style="font-size:.65rem;"></i>
                                    Koran
                                </span>
                            @endif
                        </td>
                        <td>
                            <span class="{{ $log->document_label ? 'fw-medium' : 'text-secondary fst-italic' }}">
                                {{ $log->document_label ?: '(tidak ada label)' }}
                            </span>
                        </td>
                        <td style="white-space:nowrap;">
                            <div style="font-size:0.87rem;">
                                {{ $log->created_at->format('d M Y') }}
                            </div>
                            <div class="text-muted" style="font-size:0.78rem;">
                                {{ $log->created_at->format('H:i') }} WIB
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if ($logs->hasPages())
        <div class="pagination-wrap">
            <div class="pagination-info">
                Menampilkan {{ $logs->firstItem() }}–{{ $logs->lastItem() }}
                dari {{ $logs->total() }} aktivitas
            </div>
            <nav>
                <ul class="pagination mb-0">
                    @if ($logs->onFirstPage())
                        <li class="page-item disabled">
                            <span class="page-link"><i class="fa-solid fa-chevron-left"
                                    style="font-size:.7rem;"></i></span>
                        </li>
                    @else
                        <li class="page-item">
                            <a class="page-link" href="#" data-page="{{ $logs->currentPage() - 1 }}">
                                <i class="fa-solid fa-chevron-left" style="font-size:.7rem;"></i>
                            </a>
                        </li>
                    @endif
                    @foreach ($logs->getUrlRange(max(1, $logs->currentPage() - 2), min($logs->lastPage(), $logs->currentPage() + 2)) as $page => $url)
                        <li class="page-item {{ $page == $logs->currentPage() ? 'active' : '' }}">
                            <a class="page-link" href="#"
                                data-page="{{ $page }}">{{ $page }}</a>
                        </li>
                    @endforeach
                    @if ($logs->hasMorePages())
                        <li class="page-item">
                            <a class="page-link" href="#" data-page="{{ $logs->currentPage() + 1 }}">
                                <i class="fa-solid fa-chevron-right" style="font-size:.7rem;"></i>
                            </a>
                        </li>
                    @else
                        <li class="page-item disabled">
                            <span class="page-link"><i class="fa-solid fa-chevron-right"
                                    style="font-size:.7rem;"></i></span>
                        </li>
                    @endif
                </ul>
            </nav>
        </div>
    @else
        <div class="pagination-wrap">
            <div class="pagination-info">
                Menampilkan {{ $logs->total() }} aktivitas
            </div>
        </div>
    @endif
@endif
