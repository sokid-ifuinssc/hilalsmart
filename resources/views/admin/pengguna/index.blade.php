@extends('layouts.app')

@section('title', 'Data Pengguna')
@section('page-title', 'Data Pengguna')
@section('page-subtitle', 'Guru, Tendik & Siswa')

@php
    $role = request('role');
    $tabQuery = fn ($r) => array_filter(['role' => $r, 'q' => request('q')]);
    $tambahRole = in_array($role, ['guru', 'tendik', 'siswa']) ? $role : 'siswa';
@endphp

@section('content')
    <div class="card card-accent">
        <div class="tabs" role="tablist">
            <a href="{{ route('admin.pengguna.index', $tabQuery(null)) }}" class="{{ ! $role ? 'active' : '' }}"><i class="ri-group-line"></i> Semua <span class="cnt">{{ $counts['semua'] }}</span></a>
            <a href="{{ route('admin.pengguna.index', $tabQuery('guru')) }}" class="{{ $role === 'guru' ? 'active' : '' }}"><i class="ri-user-star-line"></i> Guru <span class="cnt">{{ $counts['guru'] }}</span></a>
            <a href="{{ route('admin.pengguna.index', $tabQuery('tendik')) }}" class="{{ $role === 'tendik' ? 'active' : '' }}"><i class="ri-briefcase-line"></i> Tendik <span class="cnt">{{ $counts['tendik'] }}</span></a>
            <a href="{{ route('admin.pengguna.index', $tabQuery('siswa')) }}" class="{{ $role === 'siswa' ? 'active' : '' }}"><i class="ri-graduation-cap-line"></i> Siswa <span class="cnt">{{ $counts['siswa'] }}</span></a>
            <a href="{{ route('admin.pengguna.index', $tabQuery('admin')) }}" class="{{ $role === 'admin' ? 'active' : '' }}"><i class="ri-shield-user-line"></i> Admin <span class="cnt">{{ $counts['admin'] }}</span></a>
        </div>

        <div class="card-header">
            <form method="GET" class="filters">
                @if($role)<input type="hidden" name="role" value="{{ $role }}">@endif
                <div class="search"><i class="ri-search-line"></i><input type="search" name="q" class="form-control" placeholder="Cari nama / NIS / NIP…" value="{{ request('q') }}"></div>
                @if(! $role || $role === 'siswa')
                    <select name="kelas" class="form-select" onchange="this.form.submit()">
                        <option value="">Semua kelas</option>
                        @foreach($kelasList as $k)<option value="{{ $k->id }}" @selected(request('kelas') == $k->id)>{{ $k->nama }}</option>@endforeach
                    </select>
                @endif
                <select name="status" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua status</option>
                    <option value="1" @selected(request('status') === '1')>Aktif</option>
                    <option value="0" @selected(request('status') === '0')>Nonaktif</option>
                </select>
                <button class="btn btn-soft btn-sm"><i class="ri-filter-3-line"></i> Terapkan</button>
                @if(request()->hasAny(['q', 'kelas', 'status']))<a href="{{ route('admin.pengguna.index', array_filter(['role' => $role])) }}" class="btn btn-ghost btn-sm">Reset</a>@endif
            </form>
            <div class="actions">
                <a href="{{ route('admin.pengguna.create', ['role' => $tambahRole]) }}" class="btn btn-primary btn-sm"><i class="ri-user-add-line"></i> Tambah {{ $role && $role !== 'admin' ? ucfirst($role) : 'Pengguna' }}</a>
            </div>
        </div>

        <div class="card-toolbar">
            <div class="text-xs text-muted">Menampilkan <strong>{{ $users->total() }}</strong> pengguna</div>
            <div class="actions">
                <a href="{{ route('admin.kartu-ujian.index') }}" class="btn btn-soft btn-sm"><i class="ri-id-card-line"></i> Cetak Kartu Ujian</a>
                <button type="button" class="btn btn-yellow btn-sm" onclick="openModal('modalGenPassword')"><i class="ri-key-2-line"></i> Reset Password Otomatis</button>
                <a href="{{ route('admin.pengguna.export', request()->query()) }}" class="btn btn-outline btn-sm"><i class="ri-file-excel-2-line"></i> Ekspor</a>
                <button type="button" class="btn btn-outline btn-sm" onclick="openModal('modalImport')"><i class="ri-upload-2-line"></i> Impor</button>
            </div>
        </div>

        <form id="bulkForm" action="{{ route('admin.pengguna.bulk-destroy') }}" method="POST" onsubmit="return confirm('Hapus pengguna terpilih beserta riwayat ujiannya?')">
            @csrf @method('DELETE')
            <div id="bulkBar" class="alert alert-info hidden" style="margin: 0 1.25rem 0; margin-top: 1rem; flex-wrap:wrap; gap:.5rem;">
                <i class="ri-checkbox-multiple-line"></i><div><strong data-count>0</strong> pengguna dipilih.</div>
                <div class="flex items-center gap-1 ml-auto wrap">
                    <button type="button" class="btn btn-yellow btn-sm" onclick="resetPasswordSiswaTerpilih()"><i class="ri-key-2-line"></i> Reset Acak Siswa Terpilih</button>
                    <button class="btn btn-danger btn-sm"><i class="ri-delete-bin-line"></i> Hapus terpilih</button>
                </div>
            </div>
        </form>
        <form id="bulkResetForm" action="{{ route('admin.pengguna.reset-password-bulk') }}" method="POST" class="hidden">
            @csrf
            <div id="bulkResetIds"></div>
        </form>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th class="sel"><input type="checkbox" data-check-all=".row-check" aria-label="Pilih semua"></th>
                        <th>Pengguna</th><th>Akun Login (User &amp; Pass)</th><th>Peran</th><th>Kelas</th><th class="hide-md">Kontak</th><th>Status</th><th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($users as $u)
                    <tr>
                        <td class="sel">
                            @if($u->id !== auth()->id() && ! $u->isSuperadmin())
                                <input type="checkbox" class="row-check" data-role="{{ $u->role }}" name="ids[]" value="{{ $u->id }}" form="bulkForm" aria-label="Pilih {{ $u->name }}">
                            @endif
                        </td>
                        <td>
                            <div class="cell-user">
                                <div class="avatar">{{ $u->inisial }}</div>
                                <div>
                                    <div class="n">{{ $u->name }}</div>
                                    <div class="u mono">{{ $u->username }}</div>
                                    @if($u->isSiswa() && $u->nisn)
                                        <div class="u mono" style="font-size:.7rem;">NISN/NIS: {{ $u->nisn }}</div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="text-xs">
                                <div><span class="text-muted">User:</span> <code class="mono fw-700">{{ $u->username }}</code></div>
                                <div>
                                    <span class="text-muted">Pass:</span>
                                    @if($u->password_plain)
                                        <code class="mono fw-700 text-blue">{{ $u->password_plain }}</code>
                                    @else
                                        <span class="text-muted" style="font-style: italic;" title="Otomatis tersimpan saat pengguna login atau saat password diubah/direset">Belum tercatat</span>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge {{ $u->isSuperadmin() ? 'badge-red' : ($u->isGuru() ? 'badge-green' : ($u->isTendik() ? 'badge-yellow' : 'badge-blue')) }}">{{ \App\Models\User::ROLES[$u->role] }}</span>
                            @if($u->is_admin)<span class="badge badge-yellow" title="Ditunjuk sebagai admin"><i class="ri-shield-star-line"></i> Admin</span>@endif
                        </td>
                        <td>{{ $u->kelas?->nama ?? '–' }}</td>
                        <td class="hide-md text-sm">{{ $u->no_hp ?: '–' }}@if($u->email)<div class="text-xs text-muted">{{ $u->email }}</div>@endif</td>
                        <td><span class="badge {{ $u->is_active ? 'badge-green' : 'badge-red' }}"><span class="dot"></span>{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td class="text-right">
                            <div class="actions">
                                @if(auth()->user()->isRealSuperadmin() && $u->id !== auth()->id())
                                    <form action="{{ route('superadmin.simulasi-role') }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="user_id" value="{{ $u->id }}">
                                        <button class="btn-icon ok" title="Masuk / Lihat Sebagai {{ $u->name }}"><i class="ri-user-shared-line"></i></button>
                                    </form>
                                @endif
                                @if($u->isSiswa())
                                    <a href="{{ route('admin.kartu-ujian.index', ['user_id' => $u->id, 'semua_kelas' => 1]) }}" class="btn-icon" title="Cetak Kartu Ujian {{ $u->name }}"><i class="ri-id-card-line"></i></a>
                                @endif
                                <a href="{{ route('admin.pengguna.edit', $u) }}" class="btn-icon" title="Edit Akun &amp; Password"><i class="ri-edit-line"></i></a>
                                <form action="{{ route('admin.pengguna.reset-password', $u) }}" method="POST" onsubmit="return confirm('Generate / reset kata sandi baru untuk {{ e($u->name) }}?')">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="mode" value="{{ $u->isSiswa() ? 'unik' : 'username' }}">
                                    <button class="btn-icon" title="{{ $u->isSiswa() ? 'Generate password unik baru' : 'Reset kata sandi ke username' }}"><i class="ri-key-2-line"></i></button>
                                </form>
                                @if($u->id !== auth()->id())
                                    <form action="{{ route('admin.pengguna.toggle', $u) }}" method="POST">
                                        @csrf @method('PATCH')
                                        <button class="btn-icon {{ $u->is_active ? '' : 'ok' }}" title="{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}"><i class="{{ $u->is_active ? 'ri-forbid-line' : 'ri-checkbox-circle-line' }}"></i></button>
                                    </form>
                                    <form action="{{ route('admin.pengguna.destroy', $u) }}" method="POST" onsubmit="return confirm('Hapus {{ e($u->name) }}? Riwayat ujiannya ikut terhapus.')">
                                        @csrf @method('DELETE')
                                        <button class="btn-icon danger" title="Hapus"><i class="ri-delete-bin-line"></i></button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty"><i class="ri-user-search-line" style="font-size: 2rem; display: block;"></i>Tidak ada pengguna ditemukan.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $users->links() }}
    </div>

    {{-- Modal impor --}}
    <dialog class="modal" id="modalImport">
        <form action="{{ route('admin.pengguna.import') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-header"><h3><i class="ri-upload-2-line"></i> Impor Pengguna dari Excel</h3><button type="button" class="btn-icon" onclick="this.closest('dialog').close()" aria-label="Tutup">&times;</button></div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Jenis pengguna <span class="req">*</span></label>
                    <div class="seg">
                        <label><input type="radio" name="jenis" value="siswa" checked><span>Siswa</span></label>
                        <label><input type="radio" name="jenis" value="guru"><span>Guru</span></label>
                        <label><input type="radio" name="jenis" value="tendik"><span>Tendik</span></label>
                    </div>
                </div>
                <label class="dropzone">
                    <i class="ri-file-excel-2-line"></i>
                    <div>Klik untuk memilih file <strong>.xlsx / .csv</strong></div>
                    <div class="fname"></div>
                    <input type="file" name="file" accept=".xlsx,.xls,.csv" required>
                </label>
                <div class="form-hint mt-2">Unduh template:
                    <a href="{{ route('admin.pengguna.template', 'siswa') }}">Siswa</a> ·
                    <a href="{{ route('admin.pengguna.template', 'guru') }}">Guru</a> ·
                    <a href="{{ route('admin.pengguna.template', 'tendik') }}">Tendik</a>
                </div>
                <div class="form-hint">Kolom siswa: <span class="code-tags" style="display: inline-flex;"><code>username</code><code>nisn</code><code>nama</code><code>kelas</code><code>jenis_kelamin</code><code>password</code></span>. Data dengan username yang sudah ada akan diperbarui otomatis. Password siswa harus angka maks. 6 digit (dikosongkan = dibuatkan 6 digit acak otomatis); guru/tendik disamakan dengan username.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="this.closest('dialog').close()">Batal</button>
                <button class="btn btn-primary"><i class="ri-upload-2-line"></i> Impor</button>
            </div>
        </form>
    </dialog>
    {{-- Modal Reset Password Siswa Otomatis --}}
    <dialog class="modal" id="modalGenPassword">
        <form action="{{ route('admin.pengguna.generate-password') }}" method="POST">
            @csrf
            <div class="modal-header">
                <h3><i class="ri-key-2-line"></i> Reset Password Siswa Otomatis (6 Digit Angka)</h3>
                <button type="button" class="btn-icon" onclick="this.closest('dialog').close()" aria-label="Tutup">&times;</button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info mb-3">
                    <i class="ri-shield-keyhole-line"></i>
                    <div class="text-xs">
                        Membuat password baru berupa <strong>6 digit angka acak</strong> (contoh: <code>482915</code>, <code>739104</code>) yang berbeda untuk tiap siswa. Untuk reset beberapa siswa tertentu saja, centang siswa di tabel lalu klik <strong>Reset Acak Siswa Terpilih</strong>.
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="gp_kelas">Filter Kelas</label>
                    <select id="gp_kelas" name="kelas_id" class="form-select">
                        <option value="">Seluruh Kelas (Semua Siswa)</option>
                        @foreach($kelasList as $k)
                            <option value="{{ $k->id }}" @selected(request('kelas') == $k->id)>{{ $k->nama }}</option>
                        @endforeach
                    </select>
                </div>
                @if(($eskulList ?? collect())->isNotEmpty())
                    <div class="form-group mb-0">
                        <label class="form-label" for="gp_eskul">Filter Eskul (Opsional)</label>
                        <select id="gp_eskul" name="eskul_id" class="form-select">
                            <option value="">Semua Eskul / Tidak difilter</option>
                            @foreach($eskulList as $es)
                                <option value="{{ $es->id }}">{{ $es->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="this.closest('dialog').close()">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="ri-key-2-line"></i> Reset Acak Sekarang</button>
            </div>
        </form>
    </dialog>
@endsection

@push('scripts')
<script>
    /**
     * Nama Fungsi: resetPasswordSiswaTerpilih
     * Algoritma:
     * 1. Ambil seluruh checkbox `.row-check:checked` khusus akun ber-role `siswa`.
     * 2. Jika kosong tampilkan peringatan; jika ada, minta konfirmasi reset acak 6 digit angka.
     * 3. Isi `#bulkResetIds` dan submit `#bulkResetForm`.
     */
    function resetPasswordSiswaTerpilih() {
        const siswaIds = Array.from(document.querySelectorAll('.row-check:checked'))
            .filter(c => c.dataset.role === 'siswa')
            .map(c => c.value);

        if (!siswaIds.length) {
            alert('Centang minimal 1 akun siswa yang ingin direset kata sandinya.');
            return;
        }
        if (!confirm(`Reset acak kata sandi (6 digit angka) untuk ${siswaIds.length} siswa terpilih?`)) return;

        const box = document.getElementById('bulkResetIds');
        box.innerHTML = '';
        siswaIds.forEach(id => {
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = 'ids[]';
            inp.value = id;
            box.appendChild(inp);
        });
        document.getElementById('bulkResetForm').submit();
    }
</script>
@endpush

