@extends('layouts.auth')

@section('title', 'Masuk ke HilalSmart')

@section('content')
    <div style="margin-bottom: 1.25rem; text-align: center;">
        <h2 style="font-size: 1.2rem; font-weight: 700; margin: 0 0 .25rem;">Selamat Datang</h2>
        <p style="font-size: .85rem; color: var(--gray-500); margin: 0;">Masuk dengan NIS / NIP / Username dan kata sandi Anda.</p>
    </div>

    @if(session('error'))
        <div class="alert alert-error" role="alert"><i class="ri-error-warning-fill"></i><div>{{ session('error') }}</div></div>
    @endif
    @if(session('success'))
        <div class="alert alert-success" role="status"><i class="ri-checkbox-circle-fill"></i><div>{{ session('success') }}</div></div>
    @endif

    <form action="{{ route('login.attempt') }}" method="POST" autocomplete="off">
        @csrf
        <div class="form-group">
            <label for="username" class="form-label">NIS / NIP / Username <span class="req">*</span></label>
            <div class="input-icon">
                <i class="ri-user-3-line"></i>
                <input type="text" name="username" id="username" class="form-control @error('username') is-invalid @enderror"
                       value="{{ old('username') }}" placeholder="Contoh: 2630801001" required autofocus
                       autocapitalize="none" autocomplete="username">
            </div>
            @error('username')<div class="invalid">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
            <label for="password" class="form-label">Kata Sandi <span class="req">*</span></label>
            <div class="input-icon">
                <i class="ri-lock-password-line"></i>
                <input type="password" name="password" id="password" class="form-control @error('password') is-invalid @enderror"
                       placeholder="Masukkan kata sandi" required autocomplete="current-password" style="padding-right: 2.6rem;">
                <button type="button" class="toggle-pass" onclick="togglePassword()" aria-label="Tampilkan atau sembunyikan kata sandi">
                    <i id="toggleIcon" class="ri-eye-line"></i>
                </button>
            </div>
            @error('password')<div class="invalid">{{ $message }}</div>@enderror
        </div>

        <div style="margin-bottom: 1.25rem;">
            <label class="check">
                <input type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }}>
                <span style="font-size: .82rem; color: var(--gray-600);">Ingat saya di perangkat ini</span>
            </label>
        </div>

        <button type="submit" class="btn btn-primary btn-block btn-lg">
            <i class="ri-login-box-line"></i><span>Masuk</span>
        </button>
    </form>

    <div class="alert alert-info" style="margin: 1.25rem 0 0; font-size: .78rem;">
        <i class="ri-shield-check-line"></i>
        <div>Lupa kata sandi? Hubungi admin / tata usaha sekolah untuk mereset akun Anda.</div>
    </div>

    <script>
        function togglePassword() {
            const pwd = document.getElementById('password'), icon = document.getElementById('toggleIcon');
            const show = pwd.type === 'password';
            pwd.type = show ? 'text' : 'password';
            icon.className = show ? 'ri-eye-off-line' : 'ri-eye-line';
        }
    </script>
@endsection

