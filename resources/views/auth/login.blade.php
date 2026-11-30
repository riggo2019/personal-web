@extends('layouts.app')

@section('title', 'Đăng Nhập Tài Khoản')

@section('content')
<div class="auth-container">
    <div class="card" id="login-card">
        <div class="card-header">
            <div class="brand-icon" style="margin: 0 auto 1.25rem; width: 48px; height: 48px; font-size: 1.5rem;">
                <i class="fa-solid fa-lock"></i>
            </div>
            <h1 class="card-title">Đăng Nhập</h1>
            <p class="card-subtitle">Chào mừng bạn trở lại! Nhập thông tin để đăng nhập.</p>
        </div>

        <form action="{{ route('login.post') }}" method="POST" id="form-login" novalidate>
            @csrf

            <!-- Email Field -->
            <div class="form-group">
                <label for="email" class="form-label">Địa Chỉ Email</label>
                <div class="input-wrapper">
                    <input 
                        type="email" 
                        name="email" 
                        id="email" 
                        class="form-control @error('email') is-invalid @enderror" 
                        placeholder="tenban@example.com" 
                        value="{{ old('email') }}" 
                        required 
                        autofocus
                    >
                    <i class="fa-regular fa-envelope input-icon"></i>
                </div>
                @error('email')
                    <span class="invalid-feedback" role="alert">
                        <strong>{{ $message }}</strong>
                    </span>
                @enderror
            </div>

            <!-- Password Field -->
            <div class="form-group">
                <label for="password" class="form-label">Mật Khẩu</label>
                <div class="input-wrapper">
                    <input 
                        type="password" 
                        name="password" 
                        id="password" 
                        class="form-control @error('password') is-invalid @enderror" 
                        placeholder="••••••••" 
                        required
                    >
                    <i class="fa-solid fa-key input-icon"></i>
                    <button type="button" class="toggle-password" id="toggle-password-btn" aria-label="Hiện mật khẩu">
                        <i class="fa-regular fa-eye" id="toggle-password-icon"></i>
                    </button>
                </div>
                @error('password')
                    <span class="invalid-feedback" role="alert">
                        <strong>{{ $message }}</strong>
                    </span>
                @enderror
            </div>

            <!-- Remember Me & Extra Options -->
            <div class="form-options">
                <label class="form-check">
                    <input type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                    <span class="form-check-label">Ghi nhớ đăng nhập</span>
                </label>
            </div>

            <!-- Submit Button -->
            <button type="submit" class="btn btn-primary btn-block btn-lg" id="btn-submit-login">
                <i class="fa-solid fa-arrow-right-to-bracket"></i> Đăng Nhập
            </button>
        </form>

        <div class="auth-footer">
            <p>Chưa có tài khoản? <a href="{{ route('register') }}" class="form-link" id="link-to-register">Đăng ký ngay tại đây</a></p>
            <p style="margin-top: 0.75rem;">
                <a href="{{ route('home') }}" class="form-link" style="color: var(--text-muted); font-size: 0.88rem;">
                    <i class="fa-solid fa-arrow-left"></i> Quay lại trang chủ
                </a>
            </p>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    // Toggle Password Visibility
    const toggleBtn = document.getElementById('toggle-password-btn');
    const passwordInput = document.getElementById('password');
    const toggleIcon = document.getElementById('toggle-password-icon');

    if (toggleBtn && passwordInput && toggleIcon) {
        toggleBtn.addEventListener('click', () => {
            const isPassword = passwordInput.type === 'password';
            passwordInput.type = isPassword ? 'text' : 'password';
            toggleIcon.classList.toggle('fa-eye', !isPassword);
            toggleIcon.classList.toggle('fa-eye-slash', isPassword);
        });
    }
</script>
@endsection
