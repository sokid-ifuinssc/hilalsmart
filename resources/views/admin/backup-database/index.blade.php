@extends('layouts.app')

@section('title', 'Backup & Restore Database')
@section('page-title', 'Backup & Restore Database')
@section('page-subtitle', 'Ekspor cadangan data setelah ujian selesai & pulihkan database bila ada perubahan atau kehilangan')

@php
    $backupAkhir = $riwayat['backup_terakhir'] ?? null;
    $importAkhir = $riwayat['import_terakhir'] ?? null;
    $riwayatLog = $riwayat['riwayat_log'] ?? [];

    $fmtWaktu = fn (?string $w) => $w ? \Carbon\Carbon::parse($w)->locale('id')->translatedFormat('d M Y, H:i:s') : null;
    $fmtRelatif = fn (?string $w) => $w ? \Carbon\Carbon::parse($w)->locale('id')->diffForHumans() : null;
@endphp

@section('content')
    {{-- 3 Kartu Status Utama --}}
    <div class="grid grid-3 mb-3">
        <div class="stat" style="{{ ! $backupAkhir ? 'border-color: var(--yellow-200); background: var(--yellow-50);' : '' }}">
            <div class="stat-icon {{ $backupAkhir ? 'green' : 'yellow' }}">
                <i class="ri-download-cloud-2-line"></i>
            </div>
            <div>
                <div class="stat-label">Terakhir Dibackup</div>
                @if($backupAkhir)
                    <div class="fw-700" style="font-size: 1.02rem; line-height: 1.25;">{{ $fmtWaktu($backupAkhir['waktu'] ?? null) }}</div>
                    <div class="text-xs text-muted mt-1">
                        {{ $fmtRelatif($backupAkhir['waktu'] ?? null) }} &middot; oleh <strong>{{ $backupAkhir['oleh'] ?? '-' }}</strong>
                    </div>
                    <div class="text-xs text-muted mono mt-1">
                        {{ $backupAkhir['berkas'] ?? '-' }} ({{ \App\Services\BackupDatabaseService::formatUkuran((int) ($backupAkhir['ukuran'] ?? 0)) }} &middot; {{ $backupAkhir['tabel'] ?? 0 }} tabel &middot; {{ $backupAkhir['baris'] ?? 0 }} baris)
                    </div>
                @else
                    <div class="fw-700" style="font-size: 1.02rem; color: var(--yellow-700);">Belum pernah dibackup</div>
                    <div class="text-xs text-muted mt-1">Lakukan backup setelah ujian selesai untuk arsip &amp; jaga-jaga.</div>
                @endif
            </div>
        </div>

        <div class="stat">
            <div class="stat-icon">
                <i class="ri-upload-cloud-2-line"></i>
            </div>
            <div>
                <div class="stat-label">Terakhir Diimport / Dipulihkan</div>
                @if($importAkhir)
                    <div class="fw-700" style="font-size: 1.02rem; line-height: 1.25;">{{ $fmtWaktu($importAkhir['waktu'] ?? null) }}</div>
                    <div class="text-xs text-muted mt-1">
                        {{ $fmtRelatif($importAkhir['waktu'] ?? null) }} &middot; oleh <strong>{{ $importAkhir['oleh'] ?? '-' }}</strong>
                    </div>
                    <div class="text-xs text-muted mt-1">
                        Sumber: <span class="mono">{{ $importAkhir['berkas'] ?? '-' }}</span> ({{ $importAkhir['pernyataan'] ?? 0 }} pernyataan SQL)
                    </div>
                @else
                    <div class="fw-700" style="font-size: 1.02rem;">Belum pernah diimport</div>
                    <div class="text-xs text-muted mt-1">Riwayat waktu akan tercatat otomatis setelah proses import/pulihkan selesai.</div>
                @endif
            </div>
        </div>

        <div class="stat">
            <div class="stat-icon yellow">
                <i class="ri-database-2-line"></i>
            </div>
            <div>
                <div class="stat-label">Arsip di Server ({{ $dbNama }})</div>
                <div class="stat-value">{{ count($daftar) }} <span class="text-sm fw-600 text-muted">berkas</span></div>
                <div class="text-xs text-muted mt-1">
                    Total ukuran: <strong>{{ \App\Services\BackupDatabaseService::formatUkuran($totalUkuran) }}</strong> &middot; Kompresi: {{ $gzAktif ? '.sql.gz (aktif)' : '.sql' }}
                </div>
            </div>
        </div>
    </div>

    {{-- 2 Kartu Aksi: Export & Import --}}
    <div class="grid grid-2 mb-3" style="align-items: start;">
        <div class="card card-accent-green">
            <div class="card-header">
                <h2><i class="ri-download-2-line"></i> Export / Backup Database</h2>
            </div>
            <div class="card-body">
                <div class="alert alert-info">
                    <i class="ri-information-line"></i>
                    <div>
                        Disarankan melakukan <strong>backup setelah ujian selesai</strong> atau sebelum perubahan data besar. Berkas cadangan berisi seluruh tabel pengguna, bank soal, jadwal, jawaban, dan nilai peserta (kecuali tabel sesi sementara).
                    </div>
                </div>

                <div class="flex gap-2 wrap">
                    <form method="POST" action="{{ route('admin.backup-database.export') }}">
                        @csrf
                        <input type="hidden" name="unduh" value="1">
                        <button type="submit" class="btn btn-primary">
                            <i class="ri-download-cloud-2-line"></i> Backup &amp; Unduh ({{ $gzAktif ? '.sql.gz' : '.sql' }})
                        </button>
                    </form>

                    <form method="POST" action="{{ route('admin.backup-database.export') }}">
                        @csrf
                        <input type="hidden" name="unduh" value="0">
                        <button type="submit" class="btn btn-green">
                            <i class="ri-save-3-line"></i> Simpan Backup di Server
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="card card-accent-yellow">
            <div class="card-header">
                <h2><i class="ri-upload-2-line"></i> Import / Pulihkan Database</h2>
            </div>
            <div class="card-body">
                <div class="alert alert-warn">
                    <i class="ri-alert-line"></i>
                    <div>
                        <strong>Perhatian:</strong> Proses import akan mengganti seluruh isi data aplikasi sesuai berkas SQL yang dipilih. Sistem otomatis membuat <strong>backup pengaman</strong> (<code>sebelum-import_...</code>) terlebih dahulu sebelum menimpa data.
                    </div>
                </div>

                <form method="POST" action="{{ route('admin.backup-database.import') }}" enctype="multipart/form-data"
                      onsubmit="return confirm('Yakin ingin mengimport berkas SQL ini? Data saat ini akan diganti (backup pengaman otomatis tetap dibuat terlebih dahulu).')">
                    @csrf
                    <div class="form-group">
                        <label class="form-label" for="berkas_sql">Pilih Berkas Backup (.sql atau .sql.gz) <span class="req">*</span></label>
                        <input type="file" id="berkas_sql" name="berkas_sql" class="form-control @error('berkas_sql') is-invalid @enderror" accept=".sql,.gz,.sql.gz" required>
                        <div class="form-hint">Batas unggah server PHP: <code>upload_max_filesize={{ $maxUpload }}</code>, <code>post_max_size={{ $maxPost }}</code>.</div>
                        @error('berkas_sql')<div class="invalid">{{ $message }}</div>@enderror
                    </div>

                    <div class="form-group">
                        <label class="check">
                            <input type="checkbox" name="konfirmasi" value="1" required>
                            <span>Saya memahami data aplikasi saat ini akan diganti oleh berkas backup yang dipilih.</span>
                        </label>
                        @error('konfirmasi')<div class="invalid">{{ $message }}</div>@enderror
                    </div>

                    <button type="submit" class="btn btn-danger">
                        <i class="ri-upload-cloud-2-line"></i> Import &amp; Pulihkan Database
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- Daftar Arsip Backup Tersimpan di Server --}}
    <div class="card card-accent mb-3">
        <div class="card-header">
            <h2><i class="ri-folder-zip-line"></i> Daftar Arsip Backup di Server</h2>
            <span class="text-xs text-muted">Disimpan di <code>storage/app/backups</code></span>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Berkas</th>
                        <th>Jenis</th>
                        <th>Waktu Dibuat</th>
                        <th class="num">Ukuran</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($daftar as $i => $item)
                    <tr>
                        <td class="text-muted">{{ $i + 1 }}</td>
                        <td class="mono fw-600">{{ $item['nama'] }}</td>
                        <td>
                            @if($item['tipe'] === 'pengaman')
                                <span class="badge badge-yellow">Pengaman Otomatis</span>
                            @else
                                <span class="badge badge-green">Backup</span>
                            @endif
                        </td>
                        <td class="text-sm">{{ \Carbon\Carbon::createFromTimestamp($item['waktu'])->locale('id')->translatedFormat('d M Y, H:i:s') }}</td>
                        <td class="num text-sm">{{ $item['ukuran_label'] }}</td>
                        <td class="text-right">
                            <div class="actions">
                                <a href="{{ route('admin.backup-database.download', $item['nama']) }}" class="btn btn-soft btn-sm" title="Unduh berkas">
                                    <i class="ri-download-line"></i> Unduh
                                </a>
                                <form method="POST" action="{{ route('admin.backup-database.restore', $item['nama']) }}"
                                      onsubmit="return confirm('Pulihkan database dari arsip {{ e($item['nama']) }}? Data saat ini akan diganti (backup pengaman otomatis dibuat terlebih dahulu).')">
                                    @csrf
                                    <button type="submit" class="btn btn-outline btn-sm" title="Pulihkan dari arsip ini">
                                        <i class="ri-history-line"></i> Pulihkan
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.backup-database.destroy', $item['nama']) }}"
                                      onsubmit="return confirm('Hapus berkas backup {{ e($item['nama']) }} dari server?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-icon danger" title="Hapus berkas">
                                        <i class="ri-delete-bin-line"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">Belum ada berkas backup tersimpan di server. Klik tombol Backup di atas untuk membuat cadangan pertama.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Riwayat Aktivitas Backup & Import --}}
    @if(! empty($riwayatLog))
        <div class="card card-accent">
            <div class="card-header">
                <h2><i class="ri-time-line"></i> Riwayat Aktivitas Backup &amp; Import Terbaru</h2>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Aktivitas</th>
                            <th>Berkas</th>
                            <th>Pelaku</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($riwayatLog as $log)
                        <tr>
                            <td class="text-sm">{{ $fmtWaktu($log['waktu'] ?? null) ?? '-' }}</td>
                            <td>
                                @if(($log['jenis'] ?? '') === 'backup')
                                    <span class="badge badge-green">Export / Backup</span>
                                @else
                                    <span class="badge badge-yellow">Import / Pulihkan</span>
                                @endif
                            </td>
                            <td class="mono text-sm">{{ $log['berkas'] ?? '-' }}</td>
                            <td class="text-sm fw-600">{{ $log['oleh'] ?? '-' }}</td>
                            <td class="text-xs text-muted">{{ $log['detail'] ?? '-' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
