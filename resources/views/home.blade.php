<!DOCTYPE html>
<html lang="vi" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Siêu Dự Án - Hệ Sinh Thái Ứng Dụng Web, Sức Khỏe & Tương Tác 3D</title>
    <meta name="description" content="Cổng ứng dụng đa năng: Theo dõi Calo & TDEE động, Game Gộp Vật Thể vật lý và Mô phỏng Ngã Tư 3D.">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,700&family=JetBrains+Mono:wght@400;600;700;800&display=swap" rel="stylesheet">

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Tailwind CSS (via CDN) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        darkBg: '#0B0B0E',
                        darkCard: 'rgba(18, 18, 24, 0.72)',
                        techOrange: '#FF5500',
                        techOrangeBright: '#FF7A00',
                        techOrangeGlow: 'rgba(255, 85, 0, 0.35)',
                    },
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'sans-serif'],
                        mono: ['JetBrains Mono', 'monospace'],
                    }
                }
            }
        }
    </script>

    <!-- Three.js (via CDN) -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>

    <!-- GSAP & ScrollTrigger (via CDN) -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>

    <style>
        :root {
            --primary-orange: #FF5500;
            --primary-bright: #FF7A00;
            --bg-color: #0B0B0E;
        }

        body {
            background-color: var(--bg-color);
            color: #f8fafc;
            font-family: 'Plus Jakarta Sans', sans-serif;
            overflow-x: hidden;
            selection-background-color: #FF5500;
            selection-color: #ffffff;
        }

        ::selection {
            background-color: #FF5500;
            color: #ffffff;
        }

        /* 3D WebGL Canvas Layer */
        #webgl-canvas-container {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            z-index: 1;
            pointer-events: none;
        }

        /* Ambient Glow & Grid */
        .ambient-glow {
            position: fixed;
            top: 15%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 650px;
            height: 650px;
            background: radial-gradient(circle, rgba(255, 85, 0, 0.18) 0%, rgba(255, 122, 0, 0.05) 45%, transparent 70%);
            filter: blur(80px);
            z-index: 0;
            pointer-events: none;
        }

        .bg-grid-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background-size: 50px 50px;
            background-image: 
                linear-gradient(to right, rgba(255, 255, 255, 0.02) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(255, 255, 255, 0.02) 1px, transparent 1px);
            z-index: 0;
            pointer-events: none;
        }

        /* Glassmorphism Classes */
        .glass-panel {
            background: rgba(15, 17, 24, 0.75);
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            box-shadow: 0 20px 40px -15px rgba(0, 0, 0, 0.7);
        }

        .glass-card {
            background: rgba(18, 20, 30, 0.65);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.07);
            transition: all 0.35s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .glass-card:hover {
            background: rgba(26, 28, 42, 0.82);
            border-color: rgba(255, 122, 0, 0.45);
            transform: translateY(-6px);
            box-shadow: 0 20px 35px -10px rgba(255, 85, 0, 0.25), 0 0 20px 1px rgba(255, 85, 0, 0.15);
        }

        /* Orange Glow Buttons */
        .btn-orange-glow {
            background: linear-gradient(135deg, #FF5500 0%, #FF7A00 100%);
            box-shadow: 0 0 25px -3px rgba(255, 85, 0, 0.6), 0 4px 15px rgba(255, 85, 0, 0.3);
            transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .btn-orange-glow:hover {
            background: linear-gradient(135deg, #ff4400 0%, #ff8c00 100%);
            box-shadow: 0 0 35px 2px rgba(255, 85, 0, 0.85), 0 6px 20px rgba(255, 122, 0, 0.45);
            transform: translateY(-2px) scale(1.02);
        }

        .btn-orange-glow:active {
            transform: translateY(1px) scale(0.98);
        }

        .btn-glass {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.12);
            transition: all 0.3s ease;
        }

        .btn-glass:hover {
            background: rgba(255, 255, 255, 0.12);
            border-color: rgba(255, 122, 0, 0.4);
            color: #ffffff;
            transform: translateY(-2px);
        }

        /* Gradient Texts */
        .gradient-text-orange {
            background: linear-gradient(135deg, #ffffff 15%, #ffe4d6 45%, #FF7A00 80%, #FF5500 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .gradient-text-pure-orange {
            background: linear-gradient(135deg, #FF8A00 0%, #FF5500 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* Animated Pulsing Dot */
        @keyframes pulseOrange {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(255, 85, 0, 0.7); }
            70% { transform: scale(1.05); box-shadow: 0 0 0 10px rgba(255, 85, 0, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(255, 85, 0, 0); }
        }

        .pulse-orange-dot {
            animation: pulseOrange 2s infinite;
        }

        .full-screen-section {
            min-height: 100vh;
            position: relative;
            z-index: 10;
        }

        /* Mega Menu Toggle Support */
        #mega-menu-wrapper.open-menu .mega-menu-panel {
            opacity: 1 !important;
            visibility: visible !important;
            pointer-events: auto !important;
            transform: translate(-50%, 0) !important;
        }
        #mega-menu-wrapper.open-menu #mega-menu-chevron {
            transform: rotate(180deg) !important;
            color: #FF7A00 !important;
        }
    </style>
</head>
<body class="bg-darkBg text-slate-100 pb-20 md:pb-0">

    <!-- Ambient Glow & Background Grid Layer -->
    <div class="ambient-glow"></div>
    <div class="bg-grid-overlay"></div>

    <!-- 3D Three.js Canvas Container (Fixed Fullscreen Background) -->
    <div id="webgl-canvas-container"></div>

    <!-- NAVIGATION BAR (Glassmorphism Header) -->
    <header class="fixed top-0 left-0 right-0 z-50 px-4 md:px-8 py-4 transition-all duration-300" id="main-header">
        <div class="max-w-7xl mx-auto glass-panel rounded-2xl px-5 py-3 flex items-center justify-between border border-white/10 shadow-2xl">
            
            <!-- Brand Logo -->
            <a href="{{ route('home') }}" class="flex items-center gap-3 group">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-[#FF5500] to-[#FF8A00] flex items-center justify-center text-white shadow-lg shadow-[#FF5500]/40 group-hover:scale-105 transition-transform">
                    <i class="fa-solid fa-cube text-lg"></i>
                </div>
                <div class="flex flex-col">
                    <span class="text-base font-extrabold tracking-tight text-white flex items-center gap-1.5">
                        SIÊU DỰ ÁN <span class="text-xs px-1.5 py-0.5 rounded bg-[#FF5500]/20 text-[#FF7A00] border border-[#FF5500]/30 font-mono font-bold">HUB</span>
                    </span>
                    <span class="text-[10px] text-slate-400 font-medium tracking-wider uppercase">Tiện Ích • Game • 3D</span>
                </div>
            </a>

            <!-- Navigation Links -->
            <nav class="hidden md:flex items-center gap-7">
                <a href="#hero" class="text-sm font-semibold text-slate-300 hover:text-[#FF7A00] transition">Trang Chủ</a>

                <!-- MEGA MENU TÍNH NĂNG -->
                <div class="relative group/menu py-2" id="mega-menu-wrapper">
                    <button class="text-sm font-semibold text-slate-300 group-hover/menu:text-[#FF7A00] transition flex items-center gap-1.5 focus:outline-none" id="btn-mega-menu" aria-haspopup="true" aria-expanded="false">
                        <span>Tính Năng</span>
                        <i class="fa-solid fa-chevron-down text-[10px] transition-transform duration-300 group-hover/menu:rotate-180 text-slate-400 group-hover/menu:text-[#FF7A00]" id="mega-menu-chevron"></i>
                    </button>

                    <!-- Mega Menu Dropdown Panel -->
                    <div class="mega-menu-panel absolute top-full left-1/2 -translate-x-1/2 pt-3 w-[92vw] sm:w-[680px] md:w-[720px] opacity-0 invisible group-hover/menu:opacity-100 group-hover/menu:visible transition-all duration-300 transform group-hover/menu:translate-y-0 translate-y-2 pointer-events-none group-hover/menu:pointer-events-auto z-50">
                        <div class="rounded-2xl p-5 border border-white/10 shadow-[0_30px_70px_-15px_rgba(0,0,0,0.95)] backdrop-blur-3xl bg-[#0c0e17] overflow-hidden relative">
                            <!-- Glow background inside menu -->
                            <div class="absolute -top-16 -right-16 w-44 h-44 bg-[#FF5500]/15 rounded-full blur-3xl pointer-events-none"></div>

                            <!-- Mega Menu Header -->
                            <div class="flex items-center justify-between pb-3 mb-3 border-b border-white/10">
                                <div class="flex items-center gap-2">
                                    <div class="w-2 h-2 rounded-full bg-[#FF5500] shadow-sm shadow-[#FF5500]"></div>
                                    <span class="text-xs font-bold uppercase tracking-wider text-slate-200">Danh Mục Tính Năng & Không Gian 3D</span>
                                </div>
                                <span class="text-[11px] font-mono text-[#FF7A00] bg-[#FF5500]/10 px-2 py-0.5 rounded border border-[#FF5500]/30 font-semibold">
                                    Dễ Dàng Mở Rộng Trang Con
                                </span>
                            </div>

                            <!-- Mega Menu Grid Items -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                
                                <!-- ITEM 1: Giả lập ngã tư 3D (Đang hoạt động) -->
                                <a href="{{ route('traffic.simulation') }}" class="group/item p-3.5 rounded-xl bg-gradient-to-br from-white/[0.06] to-white/[0.02] hover:bg-white/[0.1] border border-[#FF5500]/40 hover:border-[#FF5500] hover:shadow-lg hover:shadow-[#FF5500]/20 transition-all flex items-start gap-3 relative overflow-hidden" id="mega-menu-traffic-sim">
                                    <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-[#FF5500]/25 to-[#FF7A00]/25 border border-[#FF5500]/50 flex items-center justify-center text-[#FF7A00] text-base flex-shrink-0 group-hover/item:scale-110 transition-transform shadow-md shadow-[#FF5500]/20">
                                        <i class="fa-solid fa-traffic-light"></i>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center justify-between gap-1 mb-1">
                                            <h4 class="text-sm font-bold text-white group-hover/item:text-[#FF7A00] transition-colors truncate">
                                                Giả Lập Ngã Tư 3D
                                            </h4>
                                            <span class="text-[9px] font-extrabold uppercase px-1.5 py-0.5 rounded bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 flex-shrink-0">
                                                3D Live
                                            </span>
                                        </div>
                                        <p class="text-[12px] text-slate-400 leading-snug line-clamp-2">
                                            Mô phỏng ngã tư 4 chiều, đèn tín hiệu phát sáng & ô tô tự hành AI giữ khoảng cách an toàn.
                                        </p>
                                    </div>
                                </a>

                                <!-- ITEM 2: Game Thả & Gộp Vật Thể (Đang hoạt động) -->
                                <a href="{{ route('merge.game') }}" class="group/item p-3.5 rounded-xl bg-gradient-to-br from-white/[0.06] to-white/[0.02] hover:bg-white/[0.1] border border-amber-500/40 hover:border-amber-400 hover:shadow-lg hover:shadow-amber-500/20 transition-all flex items-start gap-3 relative overflow-hidden" id="mega-menu-merge-game">
                                    <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-amber-500/25 to-[#FF5500]/25 border border-amber-500/50 flex items-center justify-center text-amber-400 text-base flex-shrink-0 group-hover/item:scale-110 transition-transform shadow-md shadow-amber-500/20">
                                        <i class="fa-solid fa-cubes-stacked"></i>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center justify-between gap-1 mb-1">
                                            <h4 class="text-sm font-bold text-white group-hover/item:text-amber-400 transition-colors truncate">
                                                Game Gộp Vật Thể
                                            </h4>
                                            <span class="text-[9px] font-extrabold uppercase px-1.5 py-0.5 rounded bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 flex-shrink-0">
                                                Mới
                                            </span>
                                        </div>
                                        <p class="text-[12px] text-slate-400 leading-snug line-clamp-2">
                                            Tùy chỉnh ảnh PNG xóa nền, thả rơi vật lý đa giác & hút gộp cấp độ tự động.
                                        </p>
                                    </div>
                                </a>

                                <!-- ITEM 3: Theo dõi Calo, TDEE động & Cân nặng (Đang hoạt động) -->
                                <a href="{{ route('fitness.index') }}" class="group/item p-3.5 rounded-xl bg-gradient-to-br from-white/[0.06] to-white/[0.02] hover:bg-white/[0.1] border border-emerald-500/40 hover:border-emerald-400 hover:shadow-lg hover:shadow-emerald-500/20 transition-all flex items-start gap-3 relative overflow-hidden" id="mega-menu-fitness">
                                    <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-emerald-500/25 to-teal-500/25 border border-emerald-500/50 flex items-center justify-center text-emerald-400 text-base flex-shrink-0 group-hover/item:scale-110 transition-transform shadow-md shadow-emerald-500/20">
                                        <i class="fa-solid fa-fire-flame-curved"></i>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center justify-between gap-1 mb-1">
                                            <h4 class="text-sm font-bold text-white group-hover/item:text-emerald-400 transition-colors truncate">
                                                Calo, TDEE & Cân Nặng
                                            </h4>
                                            <span class="text-[9px] font-extrabold uppercase px-1.5 py-0.5 rounded bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 flex-shrink-0">
                                                Mới
                                            </span>
                                        </div>
                                        <p class="text-[12px] text-slate-400 leading-snug line-clamp-2">
                                            Tính TDEE động theo ngày, nhật ký 68+ món ăn Việt & biểu đồ cân nặng thực tế vs lý thuyết.
                                        </p>
                                    </div>
                                </a>

                                <!-- ITEM 4: Giám sát camera CCTV thông minh (Sắp ra mắt) -->
                                <div class="p-3.5 rounded-xl bg-white/[0.02] border border-white/5 opacity-75 hover:opacity-100 transition-opacity flex items-start gap-3 cursor-not-allowed">
                                    <div class="w-10 h-10 rounded-xl bg-cyan-500/10 border border-cyan-500/20 flex items-center justify-center text-cyan-400 text-base flex-shrink-0">
                                        <i class="fa-solid fa-video"></i>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center justify-between gap-1 mb-1">
                                            <h4 class="text-sm font-bold text-slate-300 truncate">
                                                CCTV Smart City 3D
                                            </h4>
                                            <span class="text-[9px] font-medium px-1.5 py-0.5 rounded bg-slate-800 text-slate-400 border border-white/10 flex-shrink-0">
                                                Sắp ra mắt
                                            </span>
                                        </div>
                                        <p class="text-[12px] text-slate-400 leading-snug line-clamp-2">
                                            Giám sát đa camera góc nhìn đường phố và nhận diện lưu lượng xe tự động.
                                        </p>
                                    </div>
                                </div>

                            </div>

                            <!-- Mega Menu Bottom Bar -->
                            <div class="mt-3.5 pt-3 border-t border-white/10 flex items-center justify-between text-[11px] text-slate-400 bg-white/[0.01] -mx-5 -mb-5 px-5 py-2.5 rounded-b-2xl">
                                <span class="flex items-center gap-1.5">
                                    <i class="fa-solid fa-circle-plus text-[#FF7A00]"></i>
                                    <span>Các trang con bổ sung sau sẽ tiếp tục được tích hợp tại menu này</span>
                                </span>
                                <a href="#features" class="text-[#FF7A00] font-semibold hover:underline flex items-center gap-1">
                                    <span>Tóm tắt tính năng</span>
                                    <i class="fa-solid fa-arrow-right text-[9px]"></i>
                                </a>
                            </div>

                        </div>
                    </div>
                </div>

                <a href="#projects" class="text-sm font-semibold text-slate-300 hover:text-[#FF7A00] transition">Nổi Bật</a>
                <a href="#contact" class="text-sm font-semibold text-slate-300 hover:text-[#FF7A00] transition">Liên Hệ</a>
            </nav>

            <!-- Auth Status & Action Buttons -->
            <div class="flex items-center gap-2 sm:gap-3">
                <a href="{{ route('fitness.index') }}" class="hidden sm:inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold text-emerald-300 bg-emerald-500/10 hover:bg-emerald-500/20 border border-emerald-500/30 transition">
                    <i class="fa-solid fa-fire-flame-curved text-emerald-400"></i>
                    <span>Calo & TDEE</span>
                </a>

                @auth
                    <div class="flex items-center gap-2 px-2.5 sm:px-3 py-1.5 rounded-xl bg-white/[0.04] border border-white/10">
                        <div class="w-7 h-7 rounded-full bg-gradient-to-tr from-[#FF5500] to-[#FF8A00] flex items-center justify-center text-white font-bold text-xs">
                            {{ strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}
                        </div>
                        <span class="text-xs font-semibold text-slate-200 hidden lg:inline">{{ Auth::user()->name }}</span>
                    </div>
                    <form action="{{ route('logout') }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="p-2 rounded-xl text-xs font-bold text-rose-400 hover:text-white hover:bg-rose-500/20 transition" title="Đăng xuất">
                            <i class="fa-solid fa-arrow-right-from-bracket"></i>
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="hidden sm:inline-block text-xs font-bold text-slate-300 hover:text-white px-2 transition">
                        Đăng nhập
                    </a>
                    <a href="{{ route('register') }}" class="btn-orange-glow px-3.5 sm:px-4 py-2 rounded-xl text-xs font-bold text-white flex items-center gap-1.5">
                        <span>Đăng ký</span>
                        <i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </a>
                @endauth

                <!-- Mobile Hamburger Button -->
                <button type="button" id="btn-mobile-menu" aria-label="Mở menu ứng dụng" aria-expanded="false"
                    class="md:hidden w-9 h-9 rounded-xl bg-white/[0.06] border border-white/15 flex items-center justify-center text-slate-200 hover:text-[#FF7A00] hover:border-[#FF7A00]/50 transition">
                    <i class="fa-solid fa-bars text-sm" id="icon-mobile-menu"></i>
                </button>
            </div>
        </div>

        <!-- Mobile Slide-Down Menu Drawer -->
        <div id="mobile-menu-drawer" class="hidden md:hidden max-w-7xl mx-auto mt-2.5 glass-panel rounded-2xl p-4 border border-white/15 shadow-2xl space-y-3">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 px-1 flex items-center gap-1.5">
                <span class="w-1.5 h-1.5 rounded-full bg-[#FF5500]"></span> Danh Mục Ứng Dụng
            </div>
            <div class="grid grid-cols-1 gap-2">
                <a href="{{ route('fitness.index') }}" class="flex items-center gap-3 p-3 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-white active:scale-[0.99] transition">
                    <div class="w-9 h-9 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center flex-shrink-0">
                        <i class="fa-solid fa-fire-flame-curved"></i>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="text-sm font-bold flex items-center gap-2">
                            Calo, TDEE & Cân Nặng
                            <span class="text-[9px] px-1.5 py-0.5 rounded bg-emerald-500/20 text-emerald-300 uppercase">Sức khỏe</span>
                        </div>
                        <div class="text-[11px] text-slate-400 truncate">Theo dõi ăn uống, TDEE động, biểu đồ & nhập Excel/SQL</div>
                    </div>
                    <i class="fa-solid fa-chevron-right text-xs text-slate-500"></i>
                </a>

                <a href="{{ route('merge.game') }}" class="flex items-center gap-3 p-3 rounded-xl bg-amber-500/10 border border-amber-500/30 text-white active:scale-[0.99] transition">
                    <div class="w-9 h-9 rounded-xl bg-amber-500/20 text-amber-400 flex items-center justify-center flex-shrink-0">
                        <i class="fa-solid fa-cubes-stacked"></i>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="text-sm font-bold flex items-center gap-2">
                            Game Gộp Vật Thể
                            <span class="text-[9px] px-1.5 py-0.5 rounded bg-amber-500/20 text-amber-300 uppercase">Giải trí</span>
                        </div>
                        <div class="text-[11px] text-slate-400 truncate">Thả rơi vật lý đa giác, tự chọn ảnh PNG</div>
                    </div>
                    <i class="fa-solid fa-chevron-right text-xs text-slate-500"></i>
                </a>

                <a href="{{ route('traffic.simulation') }}" class="flex items-center gap-3 p-3 rounded-xl bg-[#FF5500]/10 border border-[#FF5500]/30 text-white active:scale-[0.99] transition">
                    <div class="w-9 h-9 rounded-xl bg-[#FF5500]/20 text-[#FF7A00] flex items-center justify-center flex-shrink-0">
                        <i class="fa-solid fa-traffic-light"></i>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="text-sm font-bold flex items-center gap-2">
                            Giả Lập Ngã Tư 3D
                            <span class="text-[9px] px-1.5 py-0.5 rounded bg-[#FF5500]/20 text-orange-300 uppercase">3D Live</span>
                        </div>
                        <div class="text-[11px] text-slate-400 truncate">Mô phỏng đèn giao thông 4 chiều & xe tự hành AI</div>
                    </div>
                    <i class="fa-solid fa-chevron-right text-xs text-slate-500"></i>
                </a>
            </div>

            <div class="pt-2 border-t border-white/10 flex items-center justify-between text-xs">
                <div class="flex items-center gap-3 text-slate-300 font-semibold">
                    <a href="#hero" class="mobile-drawer-link hover:text-[#FF7A00]">Trang chủ</a>
                    <a href="#features" class="mobile-drawer-link hover:text-[#FF7A00]">Tổng quan</a>
                    <a href="#contact" class="mobile-drawer-link hover:text-[#FF7A00]">Liên hệ</a>
                </div>
                @guest
                    <a href="{{ route('login') }}" class="text-[#FF7A00] font-bold">Đăng nhập →</a>
                @endguest
            </div>
        </div>
    </header>

    <!-- MAIN SCROLLABLE CONTENT (Controlled by GSAP ScrollTrigger) -->
    <main class="relative z-10">

        <!-- ===================================================================
             SECTION 1: HERO BANNER (3D Centerpiece & Interactive Mouse Parallax)
             =================================================================== -->
        <section id="hero" class="full-screen-section flex flex-col justify-center items-center text-center px-4 md:px-6 pt-24 pb-12">
            <div class="max-w-4xl mx-auto flex flex-col items-center">
                
                <!-- Status / Badge -->
                @auth
                    <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-emerald-500/10 border border-emerald-500/30 backdrop-blur-md mb-6 shadow-lg shadow-emerald-500/10">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-400"></span>
                        <span class="text-xs md:text-sm font-semibold text-emerald-300">TRẠNG THÁI: ĐÃ ĐĂNG NHẬP THÀNH CÔNG &bull; {{ Auth::user()->name }}</span>
                    </div>
                @else
                    <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-white/[0.04] border border-[#FF5500]/30 backdrop-blur-md mb-6 shadow-lg shadow-[#FF5500]/10">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#FF5500] pulse-orange-dot"></span>
                        <span class="text-xs md:text-sm font-semibold text-orange-200">TRẠNG THÁI: CHƯA ĐĂNG NHẬP (KHÁCH VÃNG LAI)</span>
                    </div>
                @endauth

                <!-- Main Heading -->
                <h1 class="text-3xl sm:text-5xl md:text-6xl font-extrabold tracking-tight leading-[1.12] mb-4">
                    <span class="gradient-text-orange">Hệ Sinh Thái Ứng Dụng</span><br>
                    <span class="text-white">Tiện Ích &amp;</span>
                    <span class="gradient-text-pure-orange">Tương Tác Đa Nền Tảng</span>
                </h1>

                <!-- Subtitle -->
                <p class="text-sm sm:text-base md:text-lg text-slate-300 max-w-2xl font-normal leading-relaxed mb-7 text-balance">
                    Truy cập nhanh mọi công cụ ngay tại một nơi: <span class="text-emerald-400 font-semibold">Theo dõi Calo &amp; TDEE động</span>, <span class="text-amber-400 font-semibold">Game Gộp Vật Thể</span> và <span class="text-[#FF7A00] font-semibold">Mô phỏng Ngã Tư 3D</span>.
                </p>

                <!-- Quick App Launcher Grid (Chạm 1 phát vào thẳng từng ứng dụng trên cả Mobile & Desktop) -->
                <div class="w-full max-w-4xl grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4 text-left mb-8">
                    <!-- App 1: Calo, TDEE & Cân nặng -->
                    <a href="{{ route('fitness.index') }}" class="glass-card p-4 sm:p-5 rounded-2xl border border-emerald-500/40 hover:border-emerald-400 flex sm:flex-col items-center sm:items-start gap-3.5 group">
                        <div class="w-11 h-11 rounded-xl bg-emerald-500/20 border border-emerald-500/40 flex items-center justify-center text-emerald-400 text-lg flex-shrink-0 group-hover:scale-110 transition-transform">
                            <i class="fa-solid fa-fire-flame-curved"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <h3 class="text-sm sm:text-base font-extrabold text-white group-hover:text-emerald-400 transition truncate">Calo &amp; TDEE Động</h3>
                                <span class="text-[9px] font-extrabold uppercase px-1.5 py-0.5 rounded bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 flex-shrink-0">Sức khỏe</span>
                            </div>
                            <p class="text-xs text-slate-400 leading-snug line-clamp-2">
                                Nhật ký 68+ món ăn Việt, TDEE động, biểu đồ cân nặng &amp; nhập Excel/SQL.
                            </p>
                        </div>
                        <i class="fa-solid fa-arrow-right text-xs text-emerald-400 sm:hidden"></i>
                    </a>

                    <!-- App 2: Game Gộp Vật Thể -->
                    <a href="{{ route('merge.game') }}" class="glass-card p-4 sm:p-5 rounded-2xl border border-amber-500/40 hover:border-amber-400 flex sm:flex-col items-center sm:items-start gap-3.5 group">
                        <div class="w-11 h-11 rounded-xl bg-amber-500/20 border border-amber-500/40 flex items-center justify-center text-amber-400 text-lg flex-shrink-0 group-hover:scale-110 transition-transform">
                            <i class="fa-solid fa-cubes-stacked"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <h3 class="text-sm sm:text-base font-extrabold text-white group-hover:text-amber-400 transition truncate">Game Gộp Vật Thể</h3>
                                <span class="text-[9px] font-extrabold uppercase px-1.5 py-0.5 rounded bg-amber-500/20 text-amber-300 border border-amber-500/30 flex-shrink-0">Giải trí</span>
                            </div>
                            <p class="text-xs text-slate-400 leading-snug line-clamp-2">
                                Tùy chỉnh ảnh PNG xóa nền, thả rơi vật lý đa giác &amp; hút gộp cấp độ.
                            </p>
                        </div>
                        <i class="fa-solid fa-arrow-right text-xs text-amber-400 sm:hidden"></i>
                    </a>

                    <!-- App 3: Giả Lập Ngã Tư 3D -->
                    <a href="{{ route('traffic.simulation') }}" class="glass-card p-4 sm:p-5 rounded-2xl border border-[#FF5500]/40 hover:border-[#FF7A00] flex sm:flex-col items-center sm:items-start gap-3.5 group">
                        <div class="w-11 h-11 rounded-xl bg-[#FF5500]/20 border border-[#FF5500]/40 flex items-center justify-center text-[#FF7A00] text-lg flex-shrink-0 group-hover:scale-110 transition-transform">
                            <i class="fa-solid fa-traffic-light"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <h3 class="text-sm sm:text-base font-extrabold text-white group-hover:text-[#FF7A00] transition truncate">Giả Lập Ngã Tư 3D</h3>
                                <span class="text-[9px] font-extrabold uppercase px-1.5 py-0.5 rounded bg-[#FF5500]/20 text-orange-300 border border-[#FF5500]/30 flex-shrink-0">3D Live</span>
                            </div>
                            <p class="text-xs text-slate-400 leading-snug line-clamp-2">
                                Mô phỏng ngã tư 4 chiều, đèn tín hiệu phát sáng &amp; ô tô tự hành AI.
                            </p>
                        </div>
                        <i class="fa-solid fa-arrow-right text-xs text-[#FF7A00] sm:hidden"></i>
                    </a>
                </div>

                <!-- Mouse Scroll Down Hint -->
                <div class="mt-4 hidden sm:flex flex-col items-center gap-2 text-slate-400 animate-bounce">
                    <span class="text-xs uppercase tracking-widest font-semibold text-slate-400">Cuộn xuống để xem thêm</span>
                    <i class="fa-solid fa-chevron-down text-sm text-[#FF7A00]"></i>
                </div>

            </div>
        </section>


        <!-- ===================================================================
             SECTION 2: TÍNH NĂNG & CÔNG NGHỆ (Vật thể 3D dịch sang PHẢI)
             =================================================================== -->
        <section id="features" class="full-screen-section flex items-center px-4 md:px-12 py-20">
            <div class="max-w-7xl mx-auto w-full grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
                
                <!-- Left Content: 3 Feature Cards (Trượt từ dưới lên) -->
                <div class="lg:col-span-7 space-y-6" id="features-content">
                    
                    <div class="space-y-3">
                        <div class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#FF7A00]">
                            <i class="fa-solid fa-microchip"></i> Đột Phá Kiến Trúc
                        </div>
                        <h2 class="text-3xl sm:text-4xl md:text-5xl font-extrabold text-white tracking-tight">
                            Công Nghệ Đỉnh Cao <br>
                            <span class="gradient-text-pure-orange">Tối Ưu Từng Khung Hình</span>
                        </h2>
                        <p class="text-slate-300 text-sm sm:text-base max-w-xl">
                            Trải nghiệm mượt mà 60 khung hình/giây với thuật toán nội suy Lerp hiện đại, kết xuất đồ họa Three.js WebGL nhẹ nhàng không cần tải mô hình nặng nề.
                        </p>
                    </div>

                    <!-- 3 Feature Cards -->
                    <div class="space-y-4 pt-2">
                        
                        <!-- Card 1 -->
                        <div class="feature-card glass-card p-6 rounded-2xl flex items-start gap-4 cursor-pointer">
                            <div class="w-12 h-12 rounded-xl bg-[#FF5500]/15 border border-[#FF5500]/30 flex items-center justify-center text-[#FF7A00] text-xl flex-shrink-0 shadow-md shadow-[#FF5500]/20">
                                <i class="fa-solid fa-cube"></i>
                            </div>
                            <div>
                                <h3 class="text-lg font-bold text-white mb-1.5 flex items-center gap-2">
                                    WebGL 3D Procedural
                                    <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">Zero Model CORS</span>
                                </h3>
                                <p class="text-slate-400 text-sm leading-relaxed">
                                    100% hình học toán học tích hợp sẵn, khởi động tức thì trong mili-giây mà không lo lỗi tải tệp 3D hay vấn đề đường truyền mạng.
                                </p>
                            </div>
                        </div>

                        <!-- Card 2 -->
                        <div class="feature-card glass-card p-6 rounded-2xl flex items-start gap-4 cursor-pointer">
                            <div class="w-12 h-12 rounded-xl bg-[#FF7A00]/15 border border-[#FF7A00]/30 flex items-center justify-center text-[#FF7A00] text-xl flex-shrink-0 shadow-md shadow-[#FF7A00]/20">
                                <i class="fa-solid fa-compass-drafting"></i>
                            </div>
                            <div>
                                <h3 class="text-lg font-bold text-white mb-1.5 flex items-center gap-2">
                                    GSAP ScrollTrigger Animation
                                    <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-[#FF5500]/15 text-[#FF7A00] border border-[#FF5500]/30">Scroll-Driven</span>
                                </h3>
                                <p class="text-slate-400 text-sm leading-relaxed">
                                    Đồng bộ chuyển động giữa bánh xe cuộn chuột và tọa độ vật thể 3D, điều khiển góc quay, thu phóng camera tinh vi theo từng phân đoạn.
                                </p>
                            </div>
                        </div>

                        <!-- Card 3 -->
                        <div class="feature-card glass-card p-6 rounded-2xl flex items-start gap-4 cursor-pointer">
                            <div class="w-12 h-12 rounded-xl bg-orange-500/15 border border-orange-500/30 flex items-center justify-center text-[#FF7A00] text-xl flex-shrink-0 shadow-md shadow-orange-500/20">
                                <i class="fa-solid fa-wand-magic-sparkles"></i>
                            </div>
                            <div>
                                <h3 class="text-lg font-bold text-white mb-1.5 flex items-center gap-2">
                                    Glassmorphism & Tông Cam Neon
                                    <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-blue-500/10 text-blue-400 border border-blue-500/30">High-Tech UI</span>
                                </h3>
                                <p class="text-slate-400 text-sm leading-relaxed">
                                    Hệ thống bề mặt kính mờ cao cấp với ánh sáng neon cam (`#FF5500`), tạo độ sâu ba chiều cuốn hút người dùng ngay từ cái nhìn đầu tiên.
                                </p>
                            </div>
                        </div>

                    </div>

                </div>

                <!-- Right placeholder space (The 3D Object will move here!) -->
                <div class="hidden lg:block lg:col-span-5 h-[450px]"></div>

            </div>
        </section>


        <!-- ===================================================================
             SECTION 3: DỰ ÁN & MÔ PHỎNG THỰC TẾ (Camera Zoom Sâu, Vật thể sang TRÁI)
             =================================================================== -->
        <section id="projects" class="full-screen-section flex items-center px-4 md:px-12 py-20">
            <div class="max-w-7xl mx-auto w-full grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
                
                <!-- Left placeholder space (The 3D Object core will zoom here!) -->
                <div class="hidden lg:block lg:col-span-5 h-[450px]"></div>

                <!-- Right Content: Live Numbers Counter & 3D Simulation Card -->
                <div class="lg:col-span-7 space-y-8" id="projects-content">
                    
                    <div class="space-y-3">
                        <div class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#FF7A00]">
                            <i class="fa-solid fa-diagram-project"></i> Ứng Dụng Thực Tiễn
                        </div>
                        <h2 class="text-3xl sm:text-4xl md:text-5xl font-extrabold text-white tracking-tight">
                            Mô Phỏng Trực Quan <br>
                            <span class="gradient-text-pure-orange">Đo Lường Thời Gian Thực</span>
                        </h2>
                        <p class="text-slate-300 text-sm sm:text-base max-w-xl">
                            Khám phá các dự án 3D chuyên sâu: Hệ thống mô phỏng thông minh với trí tuệ nhân tạo điều khiển luồng phương tiện và tín hiệu đèn giao thông chuẩn mực.
                        </p>
                    </div>

                    <!-- Telemetry Animated Counters Grid -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                        
                        <div class="glass-card p-4 rounded-xl text-center">
                            <div class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">FPS Đạt Được</div>
                            <div class="font-mono text-3xl font-extrabold text-white flex items-center justify-center">
                                <span class="counter-num text-emerald-400" data-target="60">0</span>
                                <span class="text-emerald-400 text-lg">+</span>
                            </div>
                            <div class="text-[10px] text-slate-400 mt-1">Mượt mà 60FPS</div>
                        </div>

                        <div class="glass-card p-4 rounded-xl text-center">
                            <div class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Độ Chính Xác</div>
                            <div class="font-mono text-3xl font-extrabold text-white flex items-center justify-center">
                                <span class="counter-num text-[#FF7A00]" data-target="99">0</span>
                                <span class="text-[#FF7A00] text-lg">.9%</span>
                            </div>
                            <div class="text-[10px] text-slate-400 mt-1">Vật lý bám đuôi</div>
                        </div>

                        <div class="glass-card p-4 rounded-xl text-center">
                            <div class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Phương Tiện</div>
                            <div class="font-mono text-3xl font-extrabold text-white flex items-center justify-center">
                                <span class="counter-num text-cyan-400" data-target="100">0</span>
                                <span class="text-cyan-400 text-lg">%</span>
                            </div>
                            <div class="text-[10px] text-slate-400 mt-1">Procedural 3D</div>
                        </div>

                        <div class="glass-card p-4 rounded-xl text-center">
                            <div class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Hướng Ngã Tư</div>
                            <div class="font-mono text-3xl font-extrabold text-white flex items-center justify-center">
                                <span class="counter-num text-purple-400" data-target="4">0</span>
                                <span class="text-purple-400 text-lg"> Chiều</span>
                            </div>
                            <div class="text-[10px] text-slate-400 mt-1">Đèn tín hiệu động</div>
                        </div>

                    </div>

                    <!-- Highlight Showcase Card for Traffic Simulation Subpage -->
                    <div class="glass-panel p-6 sm:p-7 rounded-2xl border border-[#FF5500]/30 relative overflow-hidden group">
                        <div class="absolute -right-12 -top-12 w-48 h-48 bg-[#FF5500]/20 rounded-full blur-3xl pointer-events-none"></div>

                        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-6 relative z-10">
                            <div class="space-y-2">
                                <div class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#FF5500]/20 text-[#FF7A00] border border-[#FF5500]/40">
                                    <i class="fa-solid fa-traffic-light"></i> Dự Án Nổi Bật
                                </div>
                                <h3 class="text-xl sm:text-2xl font-bold text-white">
                                    Giả Lập Ngã Tư Đèn Giao Thông 3D
                                </h3>
                                <p class="text-slate-300 text-sm max-w-md">
                                    Mô phỏng ngã tư 4 chiều hoàn chỉnh với ô tô tự hành giữ khoảng cách, cột đèn phát sáng thực tế và bảng điều khiển tham số tốc độ, mật độ xe.
                                </p>
                            </div>

                            <a href="{{ route('traffic.simulation') }}" class="btn-orange-glow px-6 py-3 rounded-xl font-bold text-white text-sm whitespace-nowrap flex items-center gap-2 group-hover:scale-105 transition-transform flex-shrink-0">
                                <span>Trải Nghiệm Ngay</span>
                                <i class="fa-solid fa-arrow-up-right-from-square text-xs"></i>
                            </a>
                        </div>
                    </div>

                </div>

            </div>
        </section>


        <!-- ===================================================================
             SECTION 4: LIÊN HỆ & FOOTER (Vật thể 3D quay về giữa, Bung hạt sáng)
             =================================================================== -->
        <section id="contact" class="full-screen-section flex flex-col justify-between px-4 md:px-12 py-20">
            
            <div class="max-w-4xl mx-auto w-full text-center my-auto">
                
                <!-- CTA Box -->
                <div class="glass-panel p-8 sm:p-12 rounded-3xl border border-[#FF5500]/40 relative overflow-hidden shadow-2xl">
                    <div class="absolute -top-24 -left-24 w-72 h-72 bg-[#FF5500]/25 rounded-full blur-3xl pointer-events-none"></div>
                    <div class="absolute -bottom-24 -right-24 w-72 h-72 bg-[#FF7A00]/25 rounded-full blur-3xl pointer-events-none"></div>

                    <div class="relative z-10 space-y-6">
                        <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-[#FF5500]/20 border border-[#FF5500]/40 text-[#FF7A00] text-xs font-bold uppercase tracking-wider">
                            <i class="fa-solid fa-rocket"></i> Sẵn Sàng Bứt Phá
                        </div>

                        <h2 class="text-3xl sm:text-5xl font-extrabold text-white tracking-tight leading-tight">
                            Bắt Đầu Dự Án Công Nghệ <br>
                            <span class="gradient-text-pure-orange">Cùng Siêu Dự Án Ngay Hôm Nay</span>
                        </h2>

                        <p class="text-slate-300 text-base max-w-xl mx-auto">
                            Chúng tôi luôn sẵn sàng đồng hành cùng bạn hiện thực hóa các ý tưởng giao diện 3D tương tác, kiến trúc web hiệu năng cao và giải pháp chuyển đổi số toàn diện.
                        </p>

                        <!-- Action Form / Buttons -->
                        <div class="pt-4 flex flex-col sm:flex-row items-center justify-center gap-4">
                            <a href="mailto:contact@sieuduan.vn" class="btn-orange-glow px-8 py-3.5 rounded-xl font-bold text-white text-base flex items-center justify-center gap-2 w-full sm:w-auto">
                                <i class="fa-regular fa-envelope"></i>
                                <span>Gửi Tin Nhắn Hợp Tác</span>
                            </a>
                            <a href="{{ route('traffic.simulation') }}" class="btn-glass px-8 py-3.5 rounded-xl font-bold text-slate-200 text-base flex items-center justify-center gap-2 w-full sm:w-auto">
                                <i class="fa-solid fa-gamepad text-[#FF7A00]"></i>
                                <span>Khám Phá Giả Lập</span>
                            </a>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Footer Bottom -->
            <footer class="mt-16 pt-8 border-t border-white/10 text-center text-xs text-slate-400">
                <div class="max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-4">
                    <div class="flex items-center gap-2 font-semibold text-slate-300">
                        <span class="w-2 h-2 rounded-full bg-[#FF5500]"></span>
                        <span>Siêu Dự Án &bull; Three.js & GSAP Showcase</span>
                    </div>
                    <div>
                        Thiết kế với <i class="fa-solid fa-heart text-[#FF5500]"></i> &bull; Nền Tảng Tương Tác Công Nghệ Cao 60FPS
                    </div>
                    <div class="flex flex-wrap items-center justify-center gap-4 text-slate-400">
                        <a href="#hero" class="hover:text-white transition">Đầu Trang</a>
                        <a href="{{ route('fitness.index') }}" class="hover:text-emerald-400 transition">Calo &amp; TDEE</a>
                        <a href="{{ route('merge.game') }}" class="hover:text-amber-400 transition">Game Gộp Vật Thể</a>
                        <a href="{{ route('traffic.simulation') }}" class="hover:text-[#FF7A00] transition">Mô Phỏng 3D</a>
                    </div>
                </div>
            </footer>

        </section>

    </main>

    <!-- Mobile Bottom Quick Access Dock -->
    <nav class="md:hidden fixed bottom-0 left-0 right-0 z-50 bg-[#0b0d14]/95 backdrop-blur-xl border-t border-white/10 px-2 py-2 grid grid-cols-4 gap-1" aria-label="Điều hướng nhanh di động">
        <a href="#hero" class="flex flex-col items-center justify-center py-1 rounded-xl text-[10px] font-bold text-slate-300 hover:text-white active:bg-white/10">
            <i class="fa-solid fa-house text-sm mb-0.5 text-[#FF7A00]"></i>
            <span>Trang chủ</span>
        </a>
        <a href="{{ route('fitness.index') }}" class="flex flex-col items-center justify-center py-1 rounded-xl text-[10px] font-bold text-emerald-300 bg-emerald-500/10 border border-emerald-500/20">
            <i class="fa-solid fa-fire-flame-curved text-sm mb-0.5 text-emerald-400"></i>
            <span>Calo &amp; TDEE</span>
        </a>
        <a href="{{ route('merge.game') }}" class="flex flex-col items-center justify-center py-1 rounded-xl text-[10px] font-bold text-amber-300 hover:bg-white/5">
            <i class="fa-solid fa-cubes-stacked text-sm mb-0.5 text-amber-400"></i>
            <span>Game Gộp</span>
        </a>
        <a href="{{ route('traffic.simulation') }}" class="flex flex-col items-center justify-center py-1 rounded-xl text-[10px] font-bold text-orange-300 hover:bg-white/5">
            <i class="fa-solid fa-traffic-light text-sm mb-0.5 text-[#FF7A00]"></i>
            <span>Ngã Tư 3D</span>
        </a>
    </nav>

    <script>
        (function () {
            const btn = document.getElementById('btn-mobile-menu');
            const drawer = document.getElementById('mobile-menu-drawer');
            const icon = document.getElementById('icon-mobile-menu');
            if (!btn || !drawer) return;

            const toggle = (forceClose = false) => {
                const isOpen = !drawer.classList.contains('hidden');
                const nextOpen = forceClose ? false : !isOpen;
                drawer.classList.toggle('hidden', !nextOpen);
                btn.setAttribute('aria-expanded', String(nextOpen));
                if (icon) {
                    icon.className = nextOpen ? 'fa-solid fa-xmark text-base' : 'fa-solid fa-bars text-sm';
                }
            };

            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                toggle();
            });
            document.querySelectorAll('.mobile-drawer-link').forEach(link => {
                link.addEventListener('click', () => toggle(true));
            });
            document.addEventListener('click', (e) => {
                if (!drawer.classList.contains('hidden') && !drawer.contains(e.target) && !btn.contains(e.target)) {
                    toggle(true);
                }
            });
        })();
    </script>

    <!-- ===================================================================
         JAVASCRIPT LOGIC: THREE.JS 3D SCENE & GSAP SCROLLTRIGGER ENGINE
         =================================================================== -->
    <script>
    (function () {
        'use strict';

        gsap.registerPlugin(ScrollTrigger);

        /* =========================================================================
           1. THREE.JS SCENE, CAMERA & RENDERER SETUP
           ========================================================================= */
        const container = document.getElementById('webgl-canvas-container');
        const scene = new THREE.Scene();

        const camera = new THREE.PerspectiveCamera(45, window.innerWidth / window.innerHeight, 0.1, 1000);
        camera.position.set(0, 0, 10);

        const renderer = new THREE.WebGLRenderer({
            antialias: true,
            alpha: true,
            powerPreference: 'high-performance'
        });
        renderer.setSize(window.innerWidth, window.innerHeight);
        renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
        renderer.toneMapping = THREE.ACESFilmicToneMapping;
        renderer.toneMappingExposure = 1.25;
        container.appendChild(renderer.domElement);

        /* =========================================================================
           2. PROCEDURAL 3D HIGH-TECH GEOMETRY
           ========================================================================= */
        const masterGroup = new THREE.Group();
        scene.add(masterGroup);

        // Central Glowing Polyhedron Core
        const coreGeo = new THREE.IcosahedronGeometry(1.65, 2);
        const coreMat = new THREE.MeshStandardMaterial({
            color: 0xFF5500,
            emissive: 0xFF4400,
            emissiveIntensity: 2.2,
            roughness: 0.15,
            metalness: 0.85,
            wireframe: false
        });
        const coreMesh = new THREE.Mesh(coreGeo, coreMat);
        masterGroup.add(coreMesh);

        // Core Point Light
        const coreLight = new THREE.PointLight(0xFF7A00, 3.5, 30);
        coreMesh.add(coreLight);

        // Outer Wireframe Cage
        const cageGeo = new THREE.IcosahedronGeometry(2.35, 1);
        const cageMat = new THREE.MeshStandardMaterial({
            color: 0xFFAA00,
            emissive: 0xFF5500,
            emissiveIntensity: 0.6,
            wireframe: true,
            transparent: true,
            opacity: 0.75,
            roughness: 0.3,
            metalness: 0.9
        });
        const cageMesh = new THREE.Mesh(cageGeo, cageMat);
        masterGroup.add(cageMesh);

        // Outer Dodecahedron Tech Shield
        const shieldGeo = new THREE.DodecahedronGeometry(2.8, 0);
        const shieldMat = new THREE.MeshStandardMaterial({
            color: 0xFF7A00,
            wireframe: true,
            transparent: true,
            opacity: 0.25,
            roughness: 0.2
        });
        const shieldMesh = new THREE.Mesh(shieldGeo, shieldMat);
        masterGroup.add(shieldMesh);

        // Orbital Gyroscope Rings with Nodes
        const ringGroup = new THREE.Group();
        masterGroup.add(ringGroup);

        const ringMat1 = new THREE.MeshStandardMaterial({
            color: 0xFF5500,
            emissive: 0xFF3300,
            emissiveIntensity: 1.2,
            roughness: 0.3,
            metalness: 0.9
        });

        const ringMat2 = new THREE.MeshStandardMaterial({
            color: 0xFFAA00,
            emissive: 0xFF7A00,
            emissiveIntensity: 0.8,
            roughness: 0.4,
            metalness: 0.8
        });

        const ring1 = new THREE.Mesh(new THREE.TorusGeometry(3.3, 0.045, 16, 100), ringMat1);
        ringGroup.add(ring1);

        const ring2 = new THREE.Mesh(new THREE.TorusGeometry(3.7, 0.04, 16, 100), ringMat2);
        ring2.rotation.x = Math.PI / 3;
        ring2.rotation.y = Math.PI / 6;
        ringGroup.add(ring2);

        const ring3 = new THREE.Mesh(new THREE.TorusGeometry(4.1, 0.035, 16, 100), ringMat1);
        ring3.rotation.x = -Math.PI / 2.5;
        ring3.rotation.z = Math.PI / 4;
        ringGroup.add(ring3);

        const nodeGeo = new THREE.SphereGeometry(0.12, 16, 16);
        const nodeMat = new THREE.MeshBasicMaterial({ color: 0xFFFFFF });

        for (let i = 0; i < 6; i++) {
            const angle = (i / 6) * Math.PI * 2;
            const node = new THREE.Mesh(nodeGeo, nodeMat);
            node.position.set(Math.cos(angle) * 3.3, Math.sin(angle) * 3.3, 0);
            ring1.add(node);
        }

        // Floating Particles Cloud (2,500 particles)
        const particleCount = 2500;
        const particleGeo = new THREE.BufferGeometry();
        const positions = new Float32Array(particleCount * 3);
        const colors = new Float32Array(particleCount * 3);

        const baseColor1 = new THREE.Color(0xFF5500);
        const baseColor2 = new THREE.Color(0xFFAA00);
        const baseColor3 = new THREE.Color(0xFFE4D6);

        for (let i = 0; i < particleCount; i++) {
            const radius = 4.5 + Math.random() * 9.0;
            const theta = Math.random() * Math.PI * 2;
            const phi = Math.acos((Math.random() * 2) - 1);

            positions[i * 3]     = radius * Math.sin(phi) * Math.cos(theta);
            positions[i * 3 + 1] = radius * Math.sin(phi) * Math.sin(theta);
            positions[i * 3 + 2] = radius * Math.cos(phi);

            const mixedColor = Math.random() > 0.5 ? baseColor1.clone().lerp(baseColor2, Math.random()) : baseColor2.clone().lerp(baseColor3, Math.random());
            colors[i * 3]     = mixedColor.r;
            colors[i * 3 + 1] = mixedColor.g;
            colors[i * 3 + 2] = mixedColor.b;
        }

        particleGeo.setAttribute('position', new THREE.BufferAttribute(positions, 3));
        particleGeo.setAttribute('color', new THREE.BufferAttribute(colors, 3));

        const particleMat = new THREE.PointsMaterial({
            size: 0.065,
            vertexColors: true,
            transparent: true,
            opacity: 0.85,
            blending: THREE.AdditiveBlending
        });

        const particleSystem = new THREE.Points(particleGeo, particleMat);
        masterGroup.add(particleSystem);

        /* =========================================================================
           3. LIGHTING
           ========================================================================= */
        const ambientLight = new THREE.AmbientLight(0x0c0e17, 1.2);
        scene.add(ambientLight);

        const keyLight = new THREE.DirectionalLight(0xFF7A00, 2.5);
        keyLight.position.set(6, 8, 8);
        scene.add(keyLight);

        const rimLight = new THREE.DirectionalLight(0x00E5FF, 0.45);
        rimLight.position.set(-8, -6, -4);
        scene.add(rimLight);

        /* =========================================================================
           4. MOUSE PARALLAX & LERP INTERPOLATION STATE
           ========================================================================= */
        const mouse = { x: 0, y: 0 };
        const targetMouse = { x: 0, y: 0 };

        window.addEventListener('mousemove', (e) => {
            targetMouse.x = (e.clientX / window.innerWidth) * 2 - 1;
            targetMouse.y = -(e.clientY / window.innerHeight) * 2 + 1;
        });

        const transformState = {
            posX: 0,
            posY: 0,
            posZ: 0,
            rotX: 0,
            rotY: 0,
            rotZ: 0,
            scale: 1.0,
            cameraZ: 10,
            particleSpread: 1.0,
            emissiveIntensity: 2.2
        };

        /* =========================================================================
           5. GSAP SCROLLTRIGGER ORCHESTRATION
           ========================================================================= */
        function initScrollAnimations() {
            const isDesktop = window.innerWidth >= 1024;
            const targetRightX = isDesktop ? 3.4 : 0;
            const targetLeftX  = isDesktop ? -3.4 : 0;

            // Timeline 1: Features (Move to Right)
            gsap.timeline({
                scrollTrigger: {
                    trigger: "#features",
                    start: "top bottom",
                    end: "center center",
                    scrub: 1.2,
                }
            })
            .to(transformState, {
                posX: targetRightX,
                posY: 0.1,
                rotY: Math.PI * 0.85,
                rotX: 0.25,
                scale: 0.85,
                cameraZ: 9.8,
                emissiveIntensity: 2.0,
                particleSpread: 1.0,
                ease: "power2.out"
            });

            // Feature cards slide up
            gsap.from(".feature-card", {
                scrollTrigger: {
                    trigger: "#features-content",
                    start: "top 80%",
                    end: "center center",
                    toggleActions: "play none none reverse",
                },
                y: 50,
                opacity: 0,
                duration: 0.8,
                stagger: 0.18,
                ease: "power3.out"
            });

            // Timeline 2: Projects (Zoom Core & Move to Left)
            gsap.timeline({
                scrollTrigger: {
                    trigger: "#projects",
                    start: "top bottom",
                    end: "center center",
                    scrub: 1.2,
                }
            })
            .to(transformState, {
                posX: targetLeftX,
                posY: 0.2,
                rotY: Math.PI * 1.8,
                rotZ: 0.35,
                scale: 1.05,
                cameraZ: 6.8,
                emissiveIntensity: 4.5,
                particleSpread: 1.2,
                ease: "power2.out"
            });

            // Counters in Section 3
            ScrollTrigger.create({
                trigger: "#projects-content",
                start: "top 75%",
                onEnter: () => {
                    document.querySelectorAll('.counter-num').forEach(counter => {
                        const target = parseInt(counter.dataset.target, 10);
                        gsap.to(counter, {
                            innerHTML: target,
                            duration: 1.8,
                            snap: { innerHTML: 1 },
                            ease: "power2.out"
                        });
                    });
                }
            });

            // Timeline 3: Contact (Return to Center & Disperse Particles)
            gsap.timeline({
                scrollTrigger: {
                    trigger: "#contact",
                    start: "top bottom",
                    end: "center center",
                    scrub: 1.2,
                }
            })
            .to(transformState, {
                posX: 0,
                posY: 0,
                rotY: Math.PI * 3.0,
                rotX: 0.1,
                scale: 1.35,
                cameraZ: 8.5,
                emissiveIntensity: 3.5,
                particleSpread: 3.2,
                ease: "power2.out"
            });
        }

        initScrollAnimations();

        window.addEventListener('resize', () => {
            camera.aspect = window.innerWidth / window.innerHeight;
            camera.updateProjectionMatrix();
            renderer.setSize(window.innerWidth, window.innerHeight);
            ScrollTrigger.refresh();
        });

        /* =========================================================================
           6. MAIN 60FPS ANIMATION LOOP & LERP ENGINE
           ========================================================================= */
        const clock = new THREE.Clock();

        function animate() {
            requestAnimationFrame(animate);

            const delta = clock.getDelta();

            mouse.x += (targetMouse.x - mouse.x) * 0.05;
            mouse.y += (targetMouse.y - mouse.y) * 0.05;

            coreMesh.rotation.y += 0.4 * delta;
            coreMesh.rotation.x += 0.2 * delta;

            cageMesh.rotation.y -= 0.25 * delta;
            cageMesh.rotation.z += 0.15 * delta;

            shieldMesh.rotation.x += 0.15 * delta;
            shieldMesh.rotation.y -= 0.18 * delta;

            ring1.rotation.z += 0.5 * delta;
            ring2.rotation.z -= 0.35 * delta;
            ring3.rotation.z += 0.42 * delta;

            particleSystem.rotation.y += 0.08 * delta;

            masterGroup.position.x += (transformState.posX - masterGroup.position.x) * 0.08;
            masterGroup.position.y += (transformState.posY - masterGroup.position.y) * 0.08;
            masterGroup.position.z += (transformState.posZ - masterGroup.position.z) * 0.08;

            const targetRotX = transformState.rotX - mouse.y * 0.45;
            const targetRotY = transformState.rotY + mouse.x * 0.65;
            masterGroup.rotation.x += (targetRotX - masterGroup.rotation.x) * 0.06;
            masterGroup.rotation.y += (targetRotY - masterGroup.rotation.y) * 0.06;

            const targetScale = transformState.scale;
            masterGroup.scale.lerp(new THREE.Vector3(targetScale, targetScale, targetScale), 0.08);

            camera.position.z += (transformState.cameraZ - camera.position.z) * 0.08;

            coreMat.emissiveIntensity += (transformState.emissiveIntensity - coreMat.emissiveIntensity) * 0.08;
            coreLight.intensity = coreMat.emissiveIntensity * 1.5;

            particleSystem.scale.lerp(new THREE.Vector3(transformState.particleSpread, transformState.particleSpread, transformState.particleSpread), 0.06);

            keyLight.position.x = 6 + mouse.x * 4;
            keyLight.position.y = 8 + mouse.y * 4;

            renderer.render(scene, camera);
        }

        animate();

        // Mega Menu Click & Outside Click Handler
        const menuWrapper = document.getElementById('mega-menu-wrapper');
        const btnMegaMenu = document.getElementById('btn-mega-menu');
        if (menuWrapper && btnMegaMenu) {
            btnMegaMenu.addEventListener('click', (e) => {
                e.stopPropagation();
                const isOpen = menuWrapper.classList.toggle('open-menu');
                btnMegaMenu.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            });

            document.addEventListener('click', (e) => {
                if (!menuWrapper.contains(e.target)) {
                    menuWrapper.classList.remove('open-menu');
                    btnMegaMenu.setAttribute('aria-expanded', 'false');
                }
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    menuWrapper.classList.remove('open-menu');
                    btnMegaMenu.setAttribute('aria-expanded', 'false');
                }
            });
        }

    })();
    </script>
</body>
</html>
