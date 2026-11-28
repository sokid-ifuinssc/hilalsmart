@extends('layouts.app')

@section('title', 'Profil Saya')
@section('page-title', 'Profil Saya')

@section('content')
    @if($user->must_change_password && $user->canChangeOwnCredentials())
        <div class="alert alert-warn"><i class="ri-lock-2-line"></i><div><strong>Ganti kata sandi sementara.</strong> Anda baru dapat membuka menu lain setelah mengganti kata sandi di bawah ini.</div></div>
    @endif

    <div class="grid grid-2" style="align-items: start;">
        <div>
            <div class="card card-accent">
                <div class="card-header"><h2><i class="ri-user-line"></i> Data Akun</h2></div>
                <div class="card-body">
                    <div class="flex items-center gap-3 mb-3">
                        <div class="avatar" style="width: 56px; height: 56px; font-size: 1.4rem;">{{ $user->inisial }}</div>
                        <div>
                            <div class="fw-700" style="font-size: 1.05rem;">{{ $user->name }}</div>
                            <span class="badge badge-blue">{{ $user->role_label }}</span>
                        </div>
                    </div>
                    <form action="{{ route('profil.update') }}" method="POST">
                        @csrf @method('PUT')
                        <div class="form-group">
                            <label class="form-label" for="username">{{ $user->label_nomor_induk }} (Username) @if($user->canChangeOwnCredentials())<span class="req">*</span>@endif</label>
                            @if($user->canChangeOwnCredentials())
                                <input type="text" id="username" name="username" class="form-control mono @error('username') is-invalid @enderror" value="{{ old('username', $user->username) }}" required maxlength="50" autocapitalize="none">
                                <div class="form-hint">Dipakai untuk login. Huruf, angka, titik, strip, atau garis bawah. Perubahan otomatis tersimpan.</div>
                            @else
                                <input type="text" id="username" class="form-control mono" value="{{ $user->username }}" readonly>
                                <div class="form-hint">Username dan kata sandi akun siswa diatur sepenuhnya oleh Admin / Superadmin.</div>
                            @endif
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="name">Nama lengkap <span class="req">*</span></label>
                            <input type="text" id="name" name="name" class="form-control" value="{{ old('name', $user->name) }}" required maxlength="150">
                        </div>
                        <div class="grid grid-2" style="gap: .75rem;">
                            <div class="form-group">
                                <label class="form-label" for="email">Email</label>
                                <input type="email" id="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" maxlength="150">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="no_hp">No. HP</label>
                                <input type="text" id="no_hp" name="no_hp" class="form-control" value="{{ old('no_hp', $user->no_hp) }}" maxlength="25" inputmode="tel">
                            </div>
                        </div>
                        @if($user->isSiswa())
                            <div class="form-group">
                                <label class="form-label">Kelas</label>
                                <input type="text" class="form-control" readonly value="{{ $user->kelas?->nama ?? '-' }}{{ $user->kelas?->jurusan ? ' · ' . $user->kelas->jurusan->nama : '' }}">
                            </div>
                        @endif
                        @if($user->isGuru())
                            <div class="form-group">
                                <label class="form-label">Mapel yang Diajar</label>
                                <div class="check-grid">
                                    @forelse($user->mapelDiampu as $m)<span class="badge badge-green">{{ $m->nama }}</span>@empty<span class="text-muted text-sm">Belum ada mapel yang ditugaskan.</span>@endforelse
                                </div>
                            </div>
                        @endif
                        <button class="btn btn-primary"><i class="ri-save-line"></i> Simpan Profil</button>
                    </form>
                </div>
            </div>
        </div>

        <div>
            @if($user->canChangeOwnCredentials())
                <div class="card card-accent-yellow" id="password">
                    <div class="card-header"><h2><i class="ri-lock-password-line"></i> Ganti Kata Sandi</h2></div>
                    <div class="card-body">
                        <form action="{{ route('profil.password') }}" method="POST" autocomplete="off">
                            @csrf @method('PUT')
                            <div class="form-group">
                                <label class="form-label" for="password_lama">Kata sandi lama <span class="req">*</span></label>
                                <input type="password" id="password_lama" name="password_lama" class="form-control @error('password_lama') is-invalid @enderror" required autocomplete="current-password">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="password_baru">Kata sandi baru <span class="req">*</span></label>
                                <input type="password" id="password_baru" name="password" class="form-control @error('password') is-invalid @enderror" required minlength="8" maxlength="100" autocomplete="new-password">
                                <div class="form-hint">Minimal 8 karakter, mengandung huruf dan angka.</div>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="password_confirmation">Ulangi kata sandi baru <span class="req">*</span></label>
                                <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" required autocomplete="new-password">
                            </div>
                            <button class="btn btn-yellow"><i class="ri-key-2-line"></i> Ganti Kata Sandi</button>
                        </form>
                    </div>
                </div>
            @else
                <div class="card card-accent-yellow">
                    <div class="card-header"><h2><i class="ri-shield-keyhole-line"></i> Info Akun &amp; Kartu Ujian</h2></div>
                    <div class="card-body">
                        <div class="alert alert-info mb-3">
                            <i class="ri-lock-line"></i>
                            <div>
                                <strong>Username dan Password Diatur Admin</strong>
                                <div class="text-xs mt-1">Akun ujian siswa (username &amp; password) dibuat oleh Admin / Panitia Ujian dan tidak bisa diubah sendiri oleh siswa.</div>
                            </div>
                        </div>
                        <p class="text-sm text-muted mb-3">Jika Anda lupa membawa atau kehilangan kartu peserta ujian fisik, Anda dapat melihat dan mencetak ulang kartu ujian cadangan di bawah ini:</p>
                        <a href="{{ route('siswa.kartu-ujian') }}" class="btn btn-primary"><i class="ri-printer-line"></i> Lihat / Cetak Kartu Ujian Saya</a>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

