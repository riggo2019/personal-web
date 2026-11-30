<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Hệ Thống Xác Thực') - Siêu Dự Án</title>
    <meta name="description" content="Trang chủ và hệ thống đăng nhập, đăng ký, đăng xuất phân quyền hiện đại trên nền tảng Laravel.">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Custom Modern Styling -->
    <link rel="stylesheet" href="{{ asset('css/auth-style.css') }}">
    @yield('styles')
</head>
<body>
    <div class="bg-grid"></div>

    <!-- Navigation Header -->
    <header class="navbar">
        <div class="container nav-inner">
            <a href="{{ route('home') }}" class="brand-logo" id="nav-brand">
                <div class="brand-icon">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>
                <span>Siêu Dự Án</span>
            </a>

            <nav>
                <ul class="nav-links">
                    <li>
                        <a href="{{ route('home') }}" class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" id="nav-home">
                            <i class="fa-solid fa-house-chimney"></i> Trang chủ
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('traffic.simulation') }}" class="nav-link {{ request()->routeIs('traffic.simulation') ? 'active' : '' }}" id="nav-traffic" style="color: #a5b4fc;">
                            <i class="fa-solid fa-traffic-light"></i> Mô Phỏng 3D
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('merge.game') }}" class="nav-link {{ request()->routeIs('merge.game') ? 'active' : '' }}" id="nav-merge-game" style="color: #fdba74;">
                            <i class="fa-solid fa-cubes-stacked"></i> Game Gộp Vật Thể
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('fitness.index') }}" class="nav-link {{ request()->routeIs('fitness.*') ? 'active' : '' }}" id="nav-fitness" style="color: #6ee7b7;">
                            <i class="fa-solid fa-fire-flame-curved"></i> Calo & TDEE
                        </a>
                    </li>

                    @auth
                        <li>
                            <div class="nav-user-badge" id="nav-user-profile">
                                <div class="nav-avatar-mini">
                                    {{ strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}
                                </div>
                                <span class="nav-user-name">{{ Auth::user()->name }}</span>
                                <span class="role-badge {{ Auth::user()->role === 'admin' ? 'admin' : '' }}">
                                    {{ Auth::user()->role ?? 'User' }}
                                </span>
                            </div>
                        </li>
                        <li>
                            <form action="{{ route('logout') }}" method="POST" style="display: inline;">
                                @csrf
                                <button type="submit" class="btn btn-danger btn-sm" id="btn-logout-header">
                                    <i class="fa-solid fa-arrow-right-from-bracket"></i> Đăng xuất
                                </button>
                            </form>
                        </li>
                    @else
                        <li>
                            <a href="{{ route('login') }}" class="nav-link {{ request()->routeIs('login') ? 'active' : '' }}" id="nav-login">
                                <i class="fa-solid fa-arrow-right-to-bracket"></i> Đăng nhập
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('register') }}" class="btn btn-primary btn-sm" id="nav-register">
                                <i class="fa-solid fa-user-plus"></i> Đăng ký
                            </a>
                        </li>
                    @endauth
                </ul>
            </nav>
        </div>
    </header>

    <!-- Main Content Container -->
    <main class="container" style="flex: 1;">
        <!-- Flash Messages -->
        <div class="alert-wrapper">
            @if(session('success'))
                <div class="alert alert-success" id="alert-success">
                    <div class="alert-icon"><i class="fa-solid fa-circle-check"></i></div>
                    <div class="alert-content">
                        <strong>Thành công!</strong> {{ session('success') }}
                    </div>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger" id="alert-error">
                    <div class="alert-icon"><i class="fa-solid fa-circle-exclamation"></i></div>
                    <div class="alert-content">
                        <strong>Lỗi!</strong> {{ session('error') }}
                    </div>
                </div>
            @endif

            @if(session('info'))
                <div class="alert alert-info" id="alert-info">
                    <div class="alert-icon"><i class="fa-solid fa-circle-info"></i></div>
                    <div class="alert-content">
                        {{ session('info') }}
                    </div>
                </div>
            @endif

            @if(session('warning'))
                <div class="alert alert-warning" id="alert-warning">
                    <div class="alert-icon"><i class="fa-solid fa-triangle-exclamation"></i></div>
                    <div class="alert-content">
                        {{ session('warning') }}
                    </div>
                </div>
            @endif

            @if ($errors->any() && !request()->routeIs('login') && !request()->routeIs('register'))
                <div class="alert alert-danger" id="alert-general-errors">
                    <div class="alert-icon"><i class="fa-solid fa-triangle-exclamation"></i></div>
                    <div class="alert-content">
                        <strong>Đã xảy ra lỗi:</strong>
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif
        </div>

        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <p>&copy; {{ date('Y') }} <strong>Siêu Dự Án</strong> - Laravel Authentication System. Xây dựng với PHP & Blade.</p>
        </div>
    </footer>

    <!-- Global Helpers Script -->
    <script>
        // Auto-dismiss alerts after 6 seconds
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(el => {
                el.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                el.style.opacity = '0';
                el.style.transform = 'translateY(-10px)';
                setTimeout(() => el.remove(), 500);
            });
        }, 6000);
    </script>
    @yield('scripts')
</body>
</html>
