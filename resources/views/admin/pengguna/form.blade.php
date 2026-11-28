@extends('layouts.app')

@php $edit = $user->exists; @endphp
@section('title', $edit ? 'Edit Pengguna' : 'Tambah Pengguna')
@section('page-title', $edit ? 'Edit Pengguna' : 'Tambah Pengguna')
@section('page-subtitle', 'Data Pengguna')

@section('content')
    @php
        $roleNow = old('role', $user->role ?: 'siswa');
        $mapelTerpilih = old('mapel_ids', $edit ? $user->mapelDiampu->pluck('id')->all() : []);
        $self = $edit && $user->id === auth()->id();
    @endphp

    <form action="{{ $edit ? route('admin.pengguna.update', $user) : route('admin.pengguna.store') }}" method="POST" autocomplete="off">
        @csrf
        @if($edit) @method('PUT') @endif

        <div class="grid grid-2" style="align-items: start;">
            <div class="card card-accent">
                <div class="card-header"><h2><i class="ri-user-line"></i> Data Pengguna</h2></div>
                <div class="card-body">
                    <div class="form-group">
                        <label class="form-label">Peran <span class="req">*</span></label>
                        <div class="seg" id="roleSeg">
                            @foreach($roleOptions as $val => $lbl)
                                <label><input type="radio" name="role" value="{{ $val }}" {{ $roleNow === $val ? 'checked' : '' }} {{ $self ? 'disabled' : '' }} onchange="onRoleChange()"><span>{{ $lbl }}</span></label>
                            @endforeach
                        </div>
                        @if($self)<input type="hidden" name="role" value="{{ $user->role }}"><div class="form-hint">Anda tidak dapat mengubah peran akun sendiri.</div>@endif
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="username"><span id="lblUsername">NIS / NIP / Username</span> <span class="req">*</span></label>
                        <input type="text" id="username" name="username" class="form-control @error('username') is-invalid @enderror" value="{{ old('username', $user->username) }}" required maxlength="50" autocapitalize="none">
                        <div class="form-hint">Dipakai untuk login. Huruf, angka, titik, strip, garis bawah.</div>
                    </div>
                    <div class="form-group" id="boxNisn">
                        <label class="form-label" for="nisn">NISN / NIS</label>
                        <input type="text" id="nisn" name="nisn" class="form-control mono @error('nisn') is-invalid @enderror" value="{{ old('nisn', $user->nisn) }}" maxlength="50" placeholder="Masukkan NISN atau NIS resmi siswa (tampil di Kartu Ujian)">
                        <div class="form-hint">Ditampilkan pada kolom <strong>NISN / NIS</strong> di Kartu Peserta Ujian (terpisah dari username login).</div>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="name">Nama lengkap <span class="req">*</span></label>
                        <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}" required maxlength="150">
                    </div>
                    <div class="grid grid-2" style="gap: .75rem;">
                        <div class="form-group">
                            <label class="form-label" for="jenis_kelamin">Jenis kelamin</label>
                            <select id="jenis_kelamin" name="jenis_kelamin" class="form-select">
                                <option value="">–</option>
                                <option value="L" @selected(old('jenis_kelamin', $user->jenis_kelamin) === 'L')>Laki-laki</option>
                                <option value="P" @selected(old('jenis_kelamin', $user->jenis_kelamin) === 'P')>Perempuan</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="no_hp">No. HP</label>
                            <input type="text" id="no_hp" name="no_hp" class="form-control" value="{{ old('no_hp', $user->no_hp) }}" maxlength="25" inputmode="tel">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="email">Email</label>
                        <input type="email" id="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" maxlength="150">
                    </div>

                    <div class="form-group" id="boxKelas">
                        <label class="form-label" for="kelas_id">Kelas <span class="req">*</span></label>
                        <select id="kelas_id" name="kelas_id" class="form-select @error('kelas_id') is-invalid @enderror">
                            <option value="">— Pilih kelas —</option>
                            @foreach($kelasList as $k)
                                <option value="{{ $k->id }}" @selected(old('kelas_id', $user->kelas_id) == $k->id)>{{ $k->nama }}{{ $k->jurusan ? ' — ' . $k->jurusan->kode : '' }}</option>
                            @endforeach
                        </select>
                        @if($kelasList->isEmpty())<div class="form-hint text-red">Belum ada kelas. <a href="{{ route('admin.kelas.index') }}">Tambah kelas</a> terlebih dahulu.</div>@endif
                    </div>
                </div>
            </div>

            <div>
                <div class="card card-accent-green">
                    <div class="card-header"><h2><i class="ri-lock-password-line"></i> Akun & Akses</h2></div>
                    <div class="card-body">
                        <div class="form-group">
                            <div class="flex items-center justify-between mb-1">
                                <label class="form-label mb-0" for="password">Kata sandi {{ $edit ? '(kosongkan bila tidak diganti)' : '' }}</label>
                                <button type="button" class="btn btn-soft btn-sm" style="padding: .15rem .5rem; font-size: .72rem;" onclick="acakPassword()">
                                    <i class="ri-key-2-line"></i> Acak Password
                                </button>
                            </div>
                            <input type="text" id="password" name="password" class="form-control mono" maxlength="100" autocomplete="new-password" placeholder="{{ $edit ? 'Biarkan kosong jika tidak diubah' : 'Kosong = otomatis 6 digit angka (siswa) / sama dgn username' }}">
                            @if($edit)
                                @if($user->password_plain)
                                    <div class="form-hint">Kata sandi terbaru: <code class="mono fw-700 text-blue">{{ $user->password_plain }}</code></div>
                                @else
                                    <div class="form-hint text-muted">Kata sandi saat ini belum tercatat (akan otomatis tersimpan saat pengguna login atau setelah Anda mengisi kata sandi baru).</div>
                                @endif
                            @endif
                            <div class="form-hint" id="hintPassword">Untuk siswa, kata sandi hanya boleh angka maksimal 6 digit (otomatis dibuatkan 6 digit acak bila kosong). Siswa tidak dapat mengubah username maupun password sendiri.</div>
                        </div>

                        @unless($self)
                            <input type="hidden" name="is_active" value="0">
                            <div class="switch-row mb-3">
                                <div><div class="t">Akun aktif</div><div class="d">Akun nonaktif tidak dapat masuk ke sistem.</div></div>
                                <label class="check"><input type="checkbox" name="is_active" value="1" {{ old('is_active', $user->is_active ?? true) ? 'checked' : '' }}></label>
                            </div>
                            <div class="switch-row" id="boxAdmin">
                                <div><div class="t"><i class="ri-shield-star-line text-yellow"></i> Jadikan admin</div><div class="d">Guru / tendik yang ditunjuk dapat mengelola pengguna, jurusan, kelas, mapel, dan seluruh ujian.</div></div>
                                <label class="check"><input type="checkbox" name="is_admin" value="1" {{ old('is_admin', $user->is_admin) ? 'checked' : '' }}></label>
                            </div>
                        @endunless
                    </div>
                </div>

                <div class="card card-accent-yellow" id="boxMapel">
                    <div class="card-header"><h2><i class="ri-book-open-line"></i> Mapel yang Ditugaskan</h2></div>
                    <div class="card-body">
                        <div class="check-grid" style="max-height: 280px; overflow-y: auto;">
                            @forelse($mapelList as $m)
                                <label class="chip-check green"><input type="checkbox" name="mapel_ids[]" value="{{ $m->id }}" {{ in_array($m->id, $mapelTerpilih) ? 'checked' : '' }}><span>{{ $m->nama }} <small style="opacity: .7;">({{ $m->jurusan_label }})</small></span></label>
                            @empty
                                <span class="text-muted text-sm">Belum ada mata pelajaran. <a href="{{ route('admin.mapel.index') }}">Tambah mapel</a>.</span>
                            @endforelse
                        </div>
                        <div class="form-hint">Guru hanya dapat mengelola soal & ujian pada mapel yang ditugaskan.</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="flex gap-2 wrap">
            <button class="btn btn-primary btn-lg"><i class="ri-save-line"></i> Simpan</button>
            <a href="{{ route('admin.pengguna.index', ['role' => $roleNow]) }}" class="btn btn-outline btn-lg">Batal</a>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    /**
     * Nama Fungsi: onRoleChange
     * Algoritma: Menyesuaikan field form & batasan password (maksimal 6 digit angka untuk role siswa) saat peran pengguna diubah.
     */
    function onRoleChange() {
        const r = (document.querySelector('input[name=role]:checked') || document.querySelector('input[name=role][type=hidden]')).value;
        document.getElementById('boxKelas').classList.toggle('hidden', r !== 'siswa');
        document.getElementById('boxNisn').classList.toggle('hidden', r !== 'siswa');
        document.getElementById('boxMapel').classList.toggle('hidden', r !== 'guru');
        const adm = document.getElementById('boxAdmin');
        if (adm) adm.classList.toggle('hidden', !(r === 'guru' || r === 'tendik'));
        document.getElementById('lblUsername').textContent = r === 'siswa' ? 'Username Login' : (r === 'superadmin' ? 'Username' : 'NIP / NUPTK / Username');

        const pwd = document.getElementById('password');
        if (pwd) {
            if (r === 'siswa') {
                pwd.maxLength = 6;
                pwd.removeAttribute('minlength');
                pwd.inputMode = 'numeric';
                pwd.setAttribute('pattern', '[0-9]{1,6}');
            } else {
                pwd.maxLength = 100;
                pwd.minLength = 6;
                pwd.inputMode = 'text';
                pwd.removeAttribute('pattern');
            }
        }
    }

    /**
     * Nama Fungsi: acakPassword
     * Algoritma: Membuat password acak 6 digit angka (100000-999999) untuk role siswa atau 6 karakter alfanumerik untuk role lain.
     */
    function acakPassword() {
        const r = (document.querySelector('input[name=role]:checked') || document.querySelector('input[name=role][type=hidden]')).value;
        if (r === 'siswa') {
            document.getElementById('password').value = String(Math.floor(100000 + Math.random() * 900000));
            return;
        }
        const chars = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';
        let code = '';
        for (let i = 0; i < 6; i++) {
            code += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        document.getElementById('password').value = code;
    }
    onRoleChange();
</script>
@endpush

