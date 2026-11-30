@extends('layouts.app')

@section('title', 'Đăng Ký Tài Khoản Mới')

@section('content')
<div class="auth-container">
    <div class="card" id="register-card">
        <div class="card-header">
            <div class="brand-icon" style="margin: 0 auto 1.25rem; width: 48px; height: 48px; font-size: 1.5rem;">
                <i class="fa-solid fa-user-plus"></i>
            </div>
            <h1 class="card-title">Tạo Tài Khoản</h1>
            <p class="card-subtitle">Gia nhập Siêu Dự Án với các thao tác đăng ký nhanh chóng.</p>
        </div>

        <form action="{{ route('register.post') }}" method="POST" id="form-register" novalidate>
            @csrf

            <!-- Full Name Field -->
            <div class="form-group">
                <label for="name" class="form-label">Họ Và Tên</label>
                <div class="input-wrapper">
                    <input 
                        type="text" 
                        name="name" 
                        id="name" 
                        class="form-control @error('name') is-invalid @enderror" 
                        placeholder="Ví dụ: Nguyễn Văn A" 
                        value="{{ old('name') }}" 
                        required 
                        autofocus
                    >
                    <i class="fa-regular fa-user input-icon"></i>
                </div>
                @error('name')
                    <span class="invalid-feedback" role="alert">
                        <strong>{{ $message }}</strong>
                    </span>
                @enderror
            </div>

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
                        placeholder="Tối thiểu 6 ký tự" 
                        required
                    >
                    <i class="fa-solid fa-key input-icon"></i>
                    <button type="button" class="toggle-password" id="toggle-reg-password-btn" aria-label="Hiện mật khẩu">
                        <i class="fa-regular fa-eye" id="toggle-reg-password-icon"></i>
                    </button>
                </div>
                <!-- Password Strength Meter -->
                <div class="password-strength-bar">
                    <div class="password-strength-fill" id="strength-fill"></div>
                </div>
                <span class="password-strength-text" id="strength-text">Độ mạnh mật khẩu: Chưa nhập</span>
                @error('password')
                    <span class="invalid-feedback" role="alert">
                        <strong>{{ $message }}</strong>
                    </span>
                @enderror
            </div>

            <!-- Password Confirmation Field -->
            <div class="form-group">
                <label for="password_confirmation" class="form-label">Xác Nhận Mật Khẩu</label>
                <div class="input-wrapper">
                    <input 
                        type="password" 
                        name="password_confirmation" 
                        id="password_confirmation" 
                        class="form-control" 
                        placeholder="Nhập lại mật khẩu phía trên" 
                        required
                    >
                    <i class="fa-solid fa-shield-check input-icon"></i>
                </div>
                <span id="password-match-hint" style="font-size: 0.8rem; margin-top: 0.35rem; display: block;"></span>
            </div>

            <!-- Submit Button -->
            <button type="submit" class="btn btn-primary btn-block btn-lg" id="btn-submit-register" style="margin-top: 1.5rem;">
                <i class="fa-solid fa-user-check"></i> Hoàn Tất Đăng Ký
            </button>
        </form>

        <div class="auth-footer">
            <p>Đã có tài khoản? <a href="{{ route('login') }}" class="form-link" id="link-to-login">Đăng nhập ngay</a></p>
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
    const toggleBtn = document.getElementById('toggle-reg-password-btn');
    const passwordInput = document.getElementById('password');
    const toggleIcon = document.getElementById('toggle-reg-password-icon');

    if (toggleBtn && passwordInput && toggleIcon) {
        toggleBtn.addEventListener('click', () => {
            const isPassword = passwordInput.type === 'password';
            passwordInput.type = isPassword ? 'text' : 'password';
            toggleIcon.classList.toggle('fa-eye', !isPassword);
            toggleIcon.classList.toggle('fa-eye-slash', isPassword);
        });
    }

    // Dynamic Password Strength Meter
    const strengthFill = document.getElementById('strength-fill');
    const strengthText = document.getElementById('strength-text');
    const confirmInput = document.getElementById('password_confirmation');
    const matchHint = document.getElementById('password-match-hint');

    if (passwordInput && strengthFill && strengthText) {
        passwordInput.addEventListener('input', () => {
            const val = passwordInput.value;
            let score = 0;
            if (val.length >= 6) score += 25;
            if (val.length >= 10) score += 25;
            if (/[0-9]/.test(val)) score += 25;
            if (/[^A-Za-z0-9]/.test(val)) score += 25;

            strengthFill.style.width = score + '%';
            if (val.length === 0) {
                strengthFill.style.backgroundColor = 'transparent';
                strengthText.textContent = 'Độ mạnh mật khẩu: Chưa nhập';
                strengthText.style.color = 'var(--text-subtle)';
            } else if (score <= 25) {
                strengthFill.style.backgroundColor = '#ef4444';
                strengthText.textContent = 'Độ mạnh: Yếu (nên có ít nhất 6 ký tự)';
                strengthText.style.color = '#ef4444';
            } else if (score <= 50) {
                strengthFill.style.backgroundColor = '#f59e0b';
                strengthText.textContent = 'Độ mạnh: Trung bình (thêm số & ký tự đặc biệt)';
                strengthText.style.color = '#f59e0b';
            } else if (score <= 75) {
                strengthFill.style.backgroundColor = '#06b6d4';
                strengthText.textContent = 'Độ mạnh: Khá tốt';
                strengthText.style.color = '#06b6d4';
            } else {
                strengthFill.style.backgroundColor = '#10b981';
                strengthText.textContent = 'Độ mạnh: Rất mạnh!';
                strengthText.style.color = '#10b981';
            }

            checkPasswordMatch();
        });
    }

    function checkPasswordMatch() {
        if (!confirmInput || !passwordInput || !matchHint) return;
        const pass = passwordInput.value;
        const conf = confirmInput.value;

        if (conf.length === 0) {
            matchHint.textContent = '';
            return;
        }

        if (pass === conf) {
            matchHint.textContent = '✓ Mật khẩu khớp nhau';
            matchHint.style.color = '#10b981';
        } else {
            matchHint.textContent = '✗ Mật khẩu chưa khớp';
            matchHint.style.color = '#ef4444';
        }
    }

    if (confirmInput) {
        confirmInput.addEventListener('input', checkPasswordMatch);
    }
</script>
@endsection
