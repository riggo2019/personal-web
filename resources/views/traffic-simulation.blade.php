<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hệ Thống Giả Lập Giao Thông Đa Làn & Giờ Cao Điểm 3D - Siêu Dự Án</title>
    <meta name="description" content="Hệ thống mô phỏng giao thông 3D hiện đại: ngã tư 3 làn xe mỗi chiều với mũi tên chỉ dẫn chính xác, dải phân cách cứng, đèn rẽ trái riêng biệt, rẽ phải liên tục và chế độ giờ cao điểm bằng Three.js.">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;600;700;800&display=swap" rel="stylesheet">

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Tailwind CSS (via CDN) -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Three.js and OrbitControls (via CDN) -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/three@0.128.0/examples/js/controls/OrbitControls.js"></script>

    <style>
        :root {
            --font-sans: 'Plus Jakarta Sans', system-ui, sans-serif;
            --font-mono: 'JetBrains Mono', monospace;
            --orange-primary: #FF5500;
            --orange-secondary: #FF7A00;
        }

        body {
            margin: 0;
            padding: 0;
            overflow: hidden;
            font-family: var(--font-sans);
            background-color: #0b0b0e;
            color: #f8fafc;
            user-select: none;
        }

        #webgl-container {
            width: 100vw;
            height: 100vh;
            position: absolute;
            top: 0;
            left: 0;
            z-index: 1;
        }

        /* High-Tech Orange Dark Glassmorphism */
        .glass-panel {
            background: rgba(12, 14, 23, 0.88);
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
            border: 1px solid rgba(255, 85, 0, 0.22);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.8), 0 0 25px -5px rgba(255, 85, 0, 0.15);
        }

        .glass-card {
            background: rgba(18, 21, 33, 0.75);
            border: 1px solid rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(14px);
            transition: all 0.25s ease;
        }
        .glass-card:hover {
            border-color: rgba(255, 85, 0, 0.4);
        }

        .glass-button {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.12);
            transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .glass-button:hover {
            background: rgba(255, 85, 0, 0.15);
            border-color: rgba(255, 85, 0, 0.45);
            color: #ffffff;
            transform: translateY(-1px);
        }
        .glass-button:active {
            transform: translateY(1px);
        }

        .btn-orange-glow {
            background: linear-gradient(135deg, #FF5500 0%, #FF7A00 100%);
            box-shadow: 0 0 20px -2px rgba(255, 85, 0, 0.6);
            transition: all 0.25s ease;
        }
        .btn-orange-glow:hover {
            box-shadow: 0 0 30px 2px rgba(255, 85, 0, 0.85);
            transform: translateY(-1px);
        }

        /* Rush Hour Active Button */
        @keyframes rushPulse {
            0% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.8), 0 0 25px rgba(255, 85, 0, 0.6); }
            70% { box-shadow: 0 0 0 10px rgba(239, 68, 68, 0), 0 0 35px rgba(255, 85, 0, 0.9); }
            100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0), 0 0 25px rgba(255, 85, 0, 0.6); }
        }
        .rush-hour-active {
            background: linear-gradient(135deg, #dc2626 0%, #ea580c 50%, #f59e0b 100%) !important;
            border-color: #f87171 !important;
            animation: rushPulse 1.8s infinite;
        }

        /* Custom Scrollbar */
        .custom-scrollbar::-webkit-scrollbar {
            width: 5px;
        }
        .custom-scrollbar::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, 0.2);
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: rgba(255, 85, 0, 0.35);
            border-radius: 999px;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 85, 0, 0.7);
        }

        /* Range Slider Orange */
        input[type="range"] {
            -webkit-appearance: none;
            width: 100%;
            height: 5px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.12);
            outline: none;
        }
        input[type="range"]::-webkit-slider-thumb {
            -webkit-appearance: none;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background: linear-gradient(135deg, #FF5500, #FF7A00);
            cursor: pointer;
            box-shadow: 0 0 12px rgba(255, 85, 0, 0.8);
            border: 2px solid #ffffff;
            transition: transform 0.15s, box-shadow 0.15s;
        }
        input[type="range"]::-webkit-slider-thumb:hover {
            transform: scale(1.2);
            box-shadow: 0 0 18px rgba(255, 85, 0, 1.0);
        }

        /* Glowing Light Indicator Animation */
        .light-glow-red {
            box-shadow: 0 0 14px 4px rgba(239, 68, 68, 0.95);
        }
        .light-glow-yellow {
            box-shadow: 0 0 14px 4px rgba(245, 158, 11, 0.95);
        }
        .light-glow-green {
            box-shadow: 0 0 14px 4px rgba(16, 185, 129, 0.95);
        }

        @keyframes pulseAlert {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.02); opacity: 0.85; }
        }
        .congestion-alert-anim {
            animation: pulseAlert 1.2s infinite ease-in-out;
        }
    </style>
</head>
<body class="bg-[#0b0b0e] text-slate-100">

    <!-- 3D WebGL Canvas Layer -->
    <div id="webgl-container"></div>

    <!-- UI Overlay Layer -->
    <div class="relative z-10 pointer-events-none w-screen h-screen flex flex-col justify-between p-3 md:p-5 overflow-hidden">

        <!-- Top Header Navigation & Live Quick Stats -->
        <header class="flex items-center justify-between pointer-events-auto">
            <div class="flex items-center gap-3">
                <a href="{{ route('home') }}" class="glass-button px-3.5 py-2 rounded-xl flex items-center gap-2 text-xs md:text-sm font-semibold text-slate-200 hover:text-white transition group" title="Quay lại Trang Chủ">
                    <i class="fa-solid fa-arrow-left text-xs text-[#FF7A00] transition group-hover:-translate-x-0.5"></i>
                    <span>Trang Chủ</span>
                </a>

                <div class="glass-panel px-4 py-2 rounded-xl flex items-center gap-3 border border-orange-500/25 shadow-lg">
                    <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-[#FF5500] to-[#FF8A00] flex items-center justify-center text-white shadow-lg shadow-orange-500/30">
                        <i class="fa-solid fa-road text-sm"></i>
                    </div>
                    <div>
                        <h1 class="text-xs md:text-sm font-extrabold tracking-tight text-white flex items-center gap-2">
                            MÔ PHỎNG NGÃ TƯ ĐA LÀN & GIỜ CAO ĐIỂM
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-[#FF5500]/20 text-[#FF7A00] border border-[#FF5500]/40 font-mono">3D PRO</span>
                        </h1>
                        <p class="text-[10px] md:text-[11px] text-slate-400 font-medium">
                            3 Làn/Chiều • Mũi Tên Chỉ Dẫn Chuẩn • Đèn Rẽ Trái Riêng • Rẽ Phải Liên Tục
                        </p>
                    </div>
                </div>
            </div>

            <!-- View Presets & Quick Actions Toolbar -->
            <div class="flex items-center gap-2">
                <div class="glass-panel p-1 rounded-xl flex items-center gap-1 border border-white/10">
                    <button id="cam-iso" class="glass-button px-2.5 py-1.5 rounded-lg text-xs font-semibold flex items-center gap-1.5 text-[#FF7A00] bg-white/10" title="Toàn Cảnh 3D Isometric [1]">
                        <i class="fa-solid fa-cube"></i> <span class="hidden sm:inline">Toàn Cảnh 3D</span>
                    </button>
                    <button id="cam-left-turn" class="glass-button px-2.5 py-1.5 rounded-lg text-xs font-semibold flex items-center gap-1.5 text-slate-400 hover:text-white" title="Làn Rẽ Trái [2]">
                        <i class="fa-solid fa-arrow-turn-up text-[10px] -scale-x-100"></i> <span class="hidden sm:inline">Làn Rẽ Trái</span>
                    </button>
                    <button id="cam-right-turn" class="glass-button px-2.5 py-1.5 rounded-lg text-xs font-semibold flex items-center gap-1.5 text-slate-400 hover:text-white" title="Làn Rẽ Phải [3]">
                        <i class="fa-solid fa-arrow-turn-up text-[10px]"></i> <span class="hidden sm:inline">Làn Rẽ Phải</span>
                    </button>
                    <button id="cam-top" class="glass-button px-2.5 py-1.5 rounded-lg text-xs font-semibold flex items-center gap-1.5 text-slate-400 hover:text-white" title="Từ Trên Cao 2D - Xem Vạch Kẻ & Mũi Tên [4]">
                        <i class="fa-solid fa-arrows-to-dot"></i> <span class="hidden sm:inline">Trên Cao (2D)</span>
                    </button>
                    <button id="cam-street" class="glass-button px-2.5 py-1.5 rounded-lg text-xs font-semibold flex items-center gap-1.5 text-slate-400 hover:text-white" title="Góc Phố Mặt Đường [5]">
                        <i class="fa-solid fa-video"></i> <span class="hidden sm:inline">Góc Phố</span>
                    </button>
                </div>

                <button id="btn-toggle-sidebar" class="glass-button p-2 rounded-xl text-slate-300 hover:text-white md:hidden" title="Thu phóng Bảng Điều Khiển">
                    <i class="fa-solid fa-sliders"></i>
                </button>
            </div>
        </header>

        <!-- Dynamic Congestion HUD Warning Banner -->
        <div id="congestion-alert-banner" class="pointer-events-auto self-center mt-2 transition-all duration-300 opacity-0 -translate-y-4 max-w-xl w-full">
            <div class="congestion-alert-anim px-4 py-2 rounded-xl bg-gradient-to-r from-red-950/90 via-orange-950/90 to-red-950/90 border border-red-500/60 shadow-xl shadow-red-900/40 backdrop-blur-md flex items-center justify-between">
                <div class="flex items-center gap-2.5 text-xs text-red-200 font-semibold">
                    <i class="fa-solid fa-triangle-exclamation text-amber-400 text-sm animate-bounce"></i>
                    <span>CẢNH BÁO: <strong id="alert-direction" class="text-white font-extrabold uppercase">Ùn Tắc Nghiêm Trọng</strong></span>
                </div>
                <div class="text-[11px] font-mono text-amber-300 bg-black/40 px-2 py-0.5 rounded border border-amber-500/30">
                    Hàng chờ: <span id="alert-queue-count" class="font-bold text-white">0</span> xe
                </div>
            </div>
        </div>

        <!-- Main Body Row (Floating Control Sidebar on right) -->
        <div class="flex-1 flex justify-end items-center my-2 overflow-hidden">
            
            <!-- Floating Glassmorphism Sidebar -->
            <aside id="control-sidebar" class="glass-panel pointer-events-auto w-full max-w-[340px] md:max-w-[380px] max-h-[calc(100vh-125px)] rounded-2xl flex flex-col overflow-hidden transition-all duration-300 ease-out shadow-2xl">
                
                <!-- Sidebar Header -->
                <div class="px-4 py-3 border-b border-orange-500/20 flex items-center justify-between bg-white/[0.02]">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-traffic-light text-[#FF7A00] text-sm"></i>
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-200">Điều Khiển Giao Thông Đa Làn</span>
                    </div>
                    <div id="fps-badge" class="font-mono text-[11px] px-2 py-0.5 rounded bg-slate-900/80 border border-orange-500/20 text-[#FF7A00] font-bold">
                        60 FPS
                    </div>
                </div>

                <!-- Scrollable Content -->
                <div class="p-4 overflow-y-auto custom-scrollbar space-y-4 text-sm">

                    <!-- SECTION 1: PROMINENT RUSH HOUR MODE TOGGLE -->
                    <div>
                        <button id="btn-rush-hour" class="w-full p-3 rounded-xl border border-orange-500/40 bg-gradient-to-r from-orange-950/50 via-slate-900/80 to-orange-950/50 hover:border-orange-500 transition-all flex items-center justify-between group shadow-lg shadow-orange-500/10">
                            <div class="flex items-center gap-3 text-left">
                                <div class="w-10 h-10 rounded-xl bg-orange-500/20 border border-orange-500/40 flex items-center justify-center text-orange-400 text-lg group-hover:scale-110 transition-transform">
                                    <i class="fa-solid fa-fire-flame-curved"></i>
                                </div>
                                <div>
                                    <div class="text-xs font-extrabold text-white flex items-center gap-1.5 uppercase tracking-wide">
                                        <span>🔥 GIỜ CAO ĐIỂM (TẮC ĐƯỜNG)</span>
                                    </div>
                                    <p class="text-[10px] text-slate-400">Tăng lưu lượng gấp 3.5x, ùn ứ dây chuyền</p>
                                </div>
                            </div>
                            <div id="badge-rush-status" class="text-[10px] font-mono px-2 py-0.5 rounded bg-slate-800 text-slate-300 border border-white/10 uppercase font-bold">
                                TẮT
                            </div>
                        </button>
                    </div>

                    <!-- SECTION 2: 6-PHASE SIGNAL DISPLAY -->
                    <div>
                        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2 flex items-center justify-between">
                            <span>Chu Kỳ Tín Hiệu 6 Pha</span>
                            <span id="current-phase-name" class="text-[#FF7A00] font-semibold text-[11px]">Bắc - Nam Đi Thẳng Xanh</span>
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <!-- North-South Card -->
                            <div id="card-ns" class="glass-card p-2.5 rounded-xl border border-white/10 transition-all duration-300">
                                <div class="flex items-center justify-between mb-1.5">
                                    <span class="text-[11px] font-bold text-slate-200">BẮC - NAM (N-S)</span>
                                    <span class="text-[9px] font-mono text-emerald-400 bg-emerald-500/10 px-1.5 py-0.2 rounded border border-emerald-500/20">3 LÀN XE</span>
                                </div>
                                
                                <div class="space-y-1 mb-2 text-[10px]">
                                    <div class="flex items-center justify-between">
                                        <span class="text-slate-400"><i class="fa-solid fa-arrow-turn-up text-[9px] -scale-x-100"></i> Rẽ trái:</span>
                                        <span id="sub-ns-left" class="font-bold text-rose-400 font-mono">ĐỎ</span>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <span class="text-slate-400"><i class="fa-solid fa-arrow-up text-[9px]"></i> Đi thẳng:</span>
                                        <span id="sub-ns-straight" class="font-bold text-emerald-400 font-mono">XANH</span>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <span class="text-slate-400"><i class="fa-solid fa-arrow-turn-up text-[9px]"></i> Rẽ phải:</span>
                                        <span class="font-bold text-emerald-400 font-mono">LIÊN TỤC</span>
                                    </div>
                                </div>

                                <div class="flex items-baseline justify-between pt-1 border-t border-white/5">
                                    <span id="label-ns-status" class="text-[11px] font-extrabold text-emerald-400 uppercase">ĐI THẲNG XANH</span>
                                    <div class="font-mono text-lg font-black text-white">
                                        <span id="timer-ns">12</span><span class="text-[10px] text-slate-400 font-normal">s</span>
                                    </div>
                                </div>
                            </div>

                            <!-- East-West Card -->
                            <div id="card-ew" class="glass-card p-2.5 rounded-xl border border-white/10 transition-all duration-300">
                                <div class="flex items-center justify-between mb-1.5">
                                    <span class="text-[11px] font-bold text-slate-200">ĐÔNG - TÂY (E-W)</span>
                                    <span class="text-[9px] font-mono text-emerald-400 bg-emerald-500/10 px-1.5 py-0.2 rounded border border-emerald-500/20">3 LÀN XE</span>
                                </div>

                                <div class="space-y-1 mb-2 text-[10px]">
                                    <div class="flex items-center justify-between">
                                        <span class="text-slate-400"><i class="fa-solid fa-arrow-turn-up text-[9px] -scale-x-100"></i> Rẽ trái:</span>
                                        <span id="sub-ew-left" class="font-bold text-rose-400 font-mono">ĐỎ</span>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <span class="text-slate-400"><i class="fa-solid fa-arrow-up text-[9px]"></i> Đi thẳng:</span>
                                        <span id="sub-ew-straight" class="font-bold text-rose-400 font-mono">ĐỎ</span>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <span class="text-slate-400"><i class="fa-solid fa-arrow-turn-up text-[9px]"></i> Rẽ phải:</span>
                                        <span class="font-bold text-emerald-400 font-mono">LIÊN TỤC</span>
                                    </div>
                                </div>

                                <div class="flex items-baseline justify-between pt-1 border-t border-white/5">
                                    <span id="label-ew-status" class="text-[11px] font-extrabold text-rose-400 uppercase">DỪNG ĐÈN ĐỎ</span>
                                    <div class="font-mono text-lg font-black text-white">
                                        <span id="timer-ew">12</span><span class="text-[10px] text-slate-400 font-normal">s</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- SECTION 3: TIMING & BEHAVIOR SLIDERS -->
                    <div class="space-y-3 pt-2 border-t border-white/10">
                        
                        <!-- Straight Green Duration -->
                        <div class="space-y-1">
                            <div class="flex justify-between items-center text-xs">
                                <label for="slider-straight" class="font-medium text-slate-300 flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span> Thời Gian Đèn Đi Thẳng
                                </label>
                                <span id="val-straight" class="font-mono text-emerald-400 font-bold">12s</span>
                            </div>
                            <input id="slider-straight" type="range" min="6" max="30" step="1" value="12">
                        </div>

                        <!-- Left-Turn Green Duration -->
                        <div class="space-y-1">
                            <div class="flex justify-between items-center text-xs">
                                <label for="slider-turn" class="font-medium text-slate-300 flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-cyan-400"></span> Thời Gian Đèn Rẽ Trái
                                </label>
                                <span id="val-turn" class="font-mono text-cyan-400 font-bold">8s</span>
                            </div>
                            <input id="slider-turn" type="range" min="4" max="20" step="1" value="8">
                        </div>

                        <!-- Vehicle Spawn Density -->
                        <div class="space-y-1">
                            <div class="flex justify-between items-center text-xs">
                                <label for="slider-density" class="font-medium text-slate-300 flex items-center gap-1.5">
                                    <i class="fa-solid fa-car text-indigo-400"></i> Mật Độ Phương Tiện
                                </label>
                                <span id="val-density" class="font-mono text-indigo-400 font-bold">Bình Thường</span>
                            </div>
                            <input id="slider-density" type="range" min="1" max="4" step="1" value="2">
                            <div class="flex justify-between text-[9px] text-slate-500 px-0.5">
                                <span>Thưa</span>
                                <span>Bình Thường</span>
                                <span>Đông Đúc</span>
                                <span>Cực Đông</span>
                            </div>
                        </div>

                        <!-- Simulation Speed -->
                        <div class="space-y-1 pt-1">
                            <div class="flex justify-between items-center text-xs">
                                <label class="font-medium text-slate-300 flex items-center gap-1.5">
                                    <i class="fa-solid fa-gauge text-[#FF7A00]"></i> Tốc Độ Mô Phỏng
                                </label>
                                <span id="val-speed" class="font-mono text-[#FF7A00] font-bold">1.0x</span>
                            </div>
                            <div class="grid grid-cols-4 gap-1.5">
                                <button data-speed="0.5" class="btn-speed glass-button py-1 rounded-lg text-xs font-semibold text-slate-400 hover:text-white">0.5x</button>
                                <button data-speed="1.0" class="btn-speed glass-button py-1 rounded-lg text-xs font-semibold text-[#FF7A00] bg-white/10">1.0x</button>
                                <button data-speed="2.0" class="btn-speed glass-button py-1 rounded-lg text-xs font-semibold text-slate-400 hover:text-white">2.0x</button>
                                <button id="btn-pause-sim" class="glass-button py-1 rounded-lg text-xs font-semibold text-amber-400 hover:bg-amber-500/20" title="Tạm dừng / Tiếp tục">
                                    <i class="fa-solid fa-pause"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- SECTION 4: MANUAL OVERRIDES -->
                    <div class="space-y-2 pt-2 border-t border-white/10">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Can Thiệp Thủ Công</div>
                        <div class="grid grid-cols-2 gap-2">
                            <button id="btn-force-switch" class="glass-button px-2.5 py-2 rounded-xl text-xs font-semibold text-white bg-orange-600/25 hover:bg-orange-600/40 border-orange-500/40 flex items-center justify-center gap-1.5">
                                <i class="fa-solid fa-forward-step text-[#FF7A00]"></i>
                                <span>Đổi Pha Đèn</span>
                            </button>
                            <button id="btn-emergency-flash" class="glass-button px-2.5 py-2 rounded-xl text-xs font-semibold text-amber-300 bg-amber-500/15 hover:bg-amber-500/30 border-amber-500/30 flex items-center justify-center gap-1.5">
                                <i class="fa-solid fa-triangle-exclamation"></i>
                                <span id="text-flash-btn">Chớp Vàng</span>
                            </button>
                        </div>
                        <button id="btn-clear-cars" class="glass-button w-full px-3 py-1.5 rounded-xl text-xs font-medium text-rose-300 hover:text-white bg-rose-500/10 hover:bg-rose-500/25 border-rose-500/20 flex items-center justify-center gap-1.5">
                            <i class="fa-solid fa-trash-can text-xs"></i>
                            <span>Dọn Dẹp Toàn Bộ Xe Đang Kẹt</span>
                        </button>
                    </div>

                    <!-- SECTION 5: LIVE TELEMETRY DASHBOARD -->
                    <div class="pt-2 border-t border-white/10 space-y-2">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Thống Kê Lưu Lượng Trực Tiếp</div>
                        <div class="grid grid-cols-2 gap-2 text-center">
                            <div class="glass-card p-2 rounded-xl">
                                <div class="text-[9px] uppercase font-semibold text-slate-400">Đã Đi Thẳng</div>
                                <div id="stat-straight" class="font-mono text-base font-bold text-emerald-400">0</div>
                            </div>
                            <div class="glass-card p-2 rounded-xl">
                                <div class="text-[9px] uppercase font-semibold text-slate-400">Đã Rẽ (Trái/Phải)</div>
                                <div id="stat-turns" class="font-mono text-base font-bold text-[#FF7A00]">0</div>
                            </div>
                            <div class="glass-card p-2 rounded-xl">
                                <div class="text-[9px] uppercase font-semibold text-slate-400">Xe Đang Chờ</div>
                                <div id="stat-queue" class="font-mono text-base font-bold text-rose-400">0</div>
                            </div>
                            <div class="glass-card p-2 rounded-xl">
                                <div class="text-[9px] uppercase font-semibold text-slate-400">Chỉ Số Kẹt Xe</div>
                                <div id="stat-congestion" class="font-mono text-base font-bold text-amber-400">12%</div>
                            </div>
                        </div>
                    </div>

                    <!-- Keyboard Shortcuts Helper -->
                    <div class="text-[10px] text-slate-400 bg-black/40 p-2.5 rounded-xl border border-white/5 space-y-1">
                        <div class="font-semibold text-slate-300 flex items-center gap-1">
                            <i class="fa-solid fa-keyboard text-[#FF7A00]"></i> Phím Tắt Tiện Ích:
                        </div>
                        <div class="flex justify-between"><span>Phím Cách (Space)</span> <span class="text-slate-300">Tạm Dừng/Chạy</span></div>
                        <div class="flex justify-between"><span>Phím 1, 2, 3, 4, 5</span> <span class="text-slate-300">Góc Quay Camera</span></div>
                        <div class="flex justify-between"><span>Phím R</span> <span class="text-orange-400 font-bold">Bật/Tắt Giờ Cao Điểm</span></div>
                        <div class="flex justify-between"><span>Phím F</span> <span class="text-slate-300">Đổi Pha Đèn Ngay</span></div>
                        <div class="flex justify-between"><span>Phím C</span> <span class="text-slate-300">Dọn Dẹp Xe</span></div>
                    </div>

                </div>
            </aside>
        </div>

        <!-- Bottom Controls / Helper Hint -->
        <footer class="pointer-events-auto flex items-center justify-between text-xs text-slate-400 px-2 py-1">
            <div class="flex items-center gap-3">
                <span class="inline-flex items-center gap-1.5"><i class="fa-solid fa-computer-mouse text-slate-300"></i> Chuột trái: Xoay 360°</span>
                <span class="hidden sm:inline-flex items-center gap-1.5"><i class="fa-solid fa-arrows-up-down-left-right text-slate-300"></i> Chuột phải: Kéo di chuyển</span>
                <span class="inline-flex items-center gap-1.5"><i class="fa-solid fa-arrows-up-down text-slate-300"></i> Cuộn chuột: Thu phóng</span>
            </div>
            <div>
                <span class="text-white font-bold">Siêu Dự Án</span> &bull; Ngã Tư Đa Làn & Giờ Cao Điểm 3D
            </div>
        </footer>

    </div>

    <!-- MAIN SIMULATION JAVASCRIPT LOGIC -->
    <script>
    (function () {
        'use strict';

        /* =========================================================================
           1. SIMULATION CONFIGURATION & STATE
           ========================================================================= */
        const CONFIG = {
            laneWidth: 3.6,             // Width of single driving lane
            medianWidth: 2.0,           // Width of concrete median divider
            stopLineDist: 14.5,         // Stop line distance from intersection center
            spawnDist: 72,              // Spawn distance from intersection center
            despawnDist: 78,            // Despawn distance
            baseCarSpeed: 13.5,         // Base cruising speed (units/s)
            acceleration: 9.0,          // Accel rate
            deceleration: 15.0,         // Braking rate
            safeFollowingDist: 3.2,     // Min distance bumper-to-bumper
            slowDownDist: 18.0,         // Decel trigger distance
        };

        const STATE = {
            // Signal timings (seconds)
            straightDuration: 12,
            turnDuration: 8,
            yellowDuration: 3,
            allRedDuration: 1.5,
            
            // Simulation controls
            simSpeed: 1.0,
            isPaused: false,
            isRushHour: false,
            isEmergencyYellow: false,
            emergencyBlinkTimer: 0,
            emergencyBlinkState: false,

            // Density: 1 (Low), 2 (Medium), 3 (High), 4 (Extreme)
            densityLevel: 2,
            spawnIntervals: [3.2, 2.0, 1.2, 0.6], // Base spawn intervals per lane

            // 6-Phase Traffic Light State Machine
            // 0: NS_STRAIGHT_GREEN, 1: NS_STRAIGHT_YELLOW, 2: NS_LEFT_GREEN, 3: ALL_RED_1,
            // 4: EW_STRAIGHT_GREEN, 5: EW_STRAIGHT_YELLOW, 6: EW_LEFT_GREEN, 7: ALL_RED_2
            phase: 0,
            phaseTimeLeft: 12,

            // Telemetry
            carsPassedStraight: 0,
            carsPassedTurns: 0,
            totalWaitTime: 0,
            totalCarsMeasured: 0,
            queuedCarsCount: 0,
        };

        const PHASE_NAMES = [
            'Bắc - Nam Đi Thẳng Xanh',
            'Bắc - Nam Vàng',
            'Bắc - Nam Rẽ Trái Xanh (Mũi Tên)',
            'Toàn Bộ Đỏ (Đệm An Toàn)',
            'Đông - Tây Đi Thẳng Xanh',
            'Đông - Tây Vàng',
            'Đông - Tây Rẽ Trái Xanh (Mũi Tên)',
            'Toàn Bộ Đỏ (Đệm An Toàn)'
        ];

        /* =========================================================================
           2. THREE.JS SCENE SETUP
           ========================================================================= */
        const container = document.getElementById('webgl-container');
        const scene = new THREE.Scene();
        scene.background = new THREE.Color(0x0a0c14);
        scene.fog = new THREE.FogExp2(0x0a0c14, 0.0075);

        const camera = new THREE.PerspectiveCamera(45, window.innerWidth / window.innerHeight, 0.1, 1000);
        camera.position.set(44, 34, 46);

        const renderer = new THREE.WebGLRenderer({ antialias: true, powerPreference: 'high-performance' });
        renderer.setSize(window.innerWidth, window.innerHeight);
        renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
        renderer.shadowMap.enabled = true;
        renderer.shadowMap.type = THREE.PCFSoftShadowMap;
        renderer.toneMapping = THREE.ACESFilmicToneMapping;
        renderer.toneMappingExposure = 1.05;
        container.appendChild(renderer.domElement);

        const controls = new THREE.OrbitControls(camera, renderer.domElement);
        controls.enableDamping = true;
        controls.dampingFactor = 0.06;
        controls.maxPolarAngle = Math.PI / 2 - 0.04;
        controls.minDistance = 8;
        controls.maxDistance = 180;
        controls.target.set(0, 0, 0);

        /* =========================================================================
           3. LIGHTING SYSTEM
           ========================================================================= */
        const ambientLight = new THREE.AmbientLight(0x283348, 1.4);
        scene.add(ambientLight);

        const sunLight = new THREE.DirectionalLight(0xfff3e0, 2.2);
        sunLight.position.set(45, 70, 35);
        sunLight.castShadow = true;
        sunLight.shadow.mapSize.width = 2048;
        sunLight.shadow.mapSize.height = 2048;
        sunLight.shadow.camera.near = 0.5;
        sunLight.shadow.camera.far = 200;
        const d = 60;
        sunLight.shadow.camera.left = -d;
        sunLight.shadow.camera.right = d;
        sunLight.shadow.camera.top = d;
        sunLight.shadow.camera.bottom = -d;
        sunLight.shadow.bias = -0.0004;
        scene.add(sunLight);

        // Subtle orange rim light
        const rimLight = new THREE.DirectionalLight(0xff5500, 0.8);
        rimLight.position.set(-50, 40, -40);
        scene.add(rimLight);

        /* =========================================================================
           4. PROCEDURAL HIGH-DEFINITION ROAD ARROW TEXTURES
           ========================================================================= */
        // Canvas texture helper for road arrows pointing towards top of texture (local +Y)
        function createArrowTexture(type) {
            const canvas = document.createElement('canvas');
            canvas.width = 128;
            canvas.height = 256;
            const ctx = canvas.getContext('2d');

            ctx.fillStyle = 'rgba(0, 0, 0, 0)';
            ctx.fillRect(0, 0, 128, 256);

            ctx.fillStyle = '#ffffff';

            if (type === 'straight') {
                // Crisp straight arrow pointing to top of canvas (Y=25)
                ctx.beginPath();
                ctx.moveTo(64, 25);
                ctx.lineTo(25, 95);
                ctx.lineTo(50, 95);
                ctx.lineTo(50, 230);
                ctx.lineTo(78, 230);
                ctx.lineTo(78, 95);
                ctx.lineTo(103, 95);
                ctx.closePath();
                ctx.fill();
            } else if (type === 'left') {
                // Clear curved arrow pointing left
                ctx.lineWidth = 26;
                ctx.strokeStyle = '#ffffff';
                ctx.lineCap = 'round';
                ctx.lineJoin = 'round';

                // Shaft curves from bottom center (64, 230) up and to the left (28, 110)
                ctx.beginPath();
                ctx.moveTo(64, 230);
                ctx.bezierCurveTo(64, 150, 60, 110, 28, 110);
                ctx.stroke();

                // Arrow head pointing Left
                ctx.beginPath();
                ctx.moveTo(12, 110);
                ctx.lineTo(48, 76);
                ctx.lineTo(48, 144);
                ctx.closePath();
                ctx.fill();
            } else if (type === 'right') {
                // Clear curved arrow pointing right
                ctx.lineWidth = 26;
                ctx.strokeStyle = '#ffffff';
                ctx.lineCap = 'round';
                ctx.lineJoin = 'round';

                // Shaft curves from bottom center (64, 230) up and to the right (100, 110)
                ctx.beginPath();
                ctx.moveTo(64, 230);
                ctx.bezierCurveTo(64, 150, 68, 110, 100, 110);
                ctx.stroke();

                // Arrow head pointing Right
                ctx.beginPath();
                ctx.moveTo(116, 110);
                ctx.lineTo(80, 76);
                ctx.lineTo(80, 144);
                ctx.closePath();
                ctx.fill();
            }

            const tex = new THREE.CanvasTexture(canvas);
            tex.anisotropy = 4;
            return tex;
        }

        const arrowTexStraight = createArrowTexture('straight');
        const arrowTexLeft = createArrowTexture('left');
        const arrowTexRight = createArrowTexture('right');

        const materials = {
            asphalt: new THREE.MeshStandardMaterial({ color: 0x141820, roughness: 0.88, metalness: 0.1 }),
            grass: new THREE.MeshStandardMaterial({ color: 0x0f2017, roughness: 0.95 }),
            sidewalk: new THREE.MeshStandardMaterial({ color: 0x3e495a, roughness: 0.8 }),
            curbMedian: new THREE.MeshStandardMaterial({ color: 0x475569, roughness: 0.7 }),
            roadMarkingWhite: new THREE.MeshBasicMaterial({ color: 0xf8fafc }),
            roadMarkingYellow: new THREE.MeshBasicMaterial({ color: 0xf59e0b }),
            metalSteel: new THREE.MeshStandardMaterial({ color: 0x64748b, roughness: 0.3, metalness: 0.85 }),
            housingDark: new THREE.MeshStandardMaterial({ color: 0x0f172a, roughness: 0.4 }),
            wheelRubber: new THREE.MeshStandardMaterial({ color: 0x08080a, roughness: 0.9 }),
            headlightOn: new THREE.MeshStandardMaterial({ color: 0xffffff, emissive: 0xffffee, emissiveIntensity: 2.5 }),
            taillightOff: new THREE.MeshStandardMaterial({ color: 0x3a0808 }),
            taillightBraking: new THREE.MeshStandardMaterial({ color: 0xff0000, emissive: 0xff0000, emissiveIntensity: 3.5 }),
        };

        /* =========================================================================
           5. ROADWAY GEOMETRY & MULTI-LANE LAYOUT (3 LANES EACH WAY)
           ========================================================================= */
        const totalRoadWidth = CONFIG.medianWidth + 6 * CONFIG.laneWidth; // 2.0 + 21.6 = 23.6
        const roadGroup = new THREE.Group();

        // 5.1 Ground terrain
        const groundGeo = new THREE.PlaneGeometry(300, 300);
        const groundMesh = new THREE.Mesh(groundGeo, materials.grass);
        groundMesh.rotation.x = -Math.PI / 2;
        groundMesh.position.y = -0.05;
        groundMesh.receiveShadow = true;
        scene.add(groundMesh);

        // 5.2 North-South Road
        const roadNSGeo = new THREE.PlaneGeometry(totalRoadWidth, CONFIG.spawnDist * 2 + 10);
        const roadNS = new THREE.Mesh(roadNSGeo, materials.asphalt);
        roadNS.rotation.x = -Math.PI / 2;
        roadNS.position.y = 0.0;
        roadNS.receiveShadow = true;
        roadGroup.add(roadNS);

        // 5.3 East-West Road
        const roadEWGeo = new THREE.PlaneGeometry(CONFIG.spawnDist * 2 + 10, totalRoadWidth);
        const roadEW = new THREE.Mesh(roadEWGeo, materials.asphalt);
        roadEW.rotation.x = -Math.PI / 2;
        roadEW.position.y = 0.002; // Prevent z-fighting
        roadEW.receiveShadow = true;
        roadGroup.add(roadEW);

        // 5.4 Raised Concrete Center Median Dividers (Dải phân cách cứng)
        function createMedian(startX, startZ, endX, endZ, isVertical) {
            const length = isVertical ? Math.abs(endZ - startZ) : Math.abs(endX - startX);
            const medianGeo = new THREE.BoxGeometry(
                isVertical ? CONFIG.medianWidth * 0.9 : length,
                0.35,
                isVertical ? length : CONFIG.medianWidth * 0.9
            );
            const medianMesh = new THREE.Mesh(medianGeo, materials.curbMedian);
            medianMesh.position.set((startX + endX) / 2, 0.175, (startZ + endZ) / 2);
            medianMesh.castShadow = true;
            medianMesh.receiveShadow = true;
            roadGroup.add(medianMesh);

            // Yellow-black warning cap at median end caps
            const capGeo = new THREE.BoxGeometry(isVertical ? CONFIG.medianWidth * 0.9 : 1.2, 0.38, isVertical ? 1.2 : CONFIG.medianWidth * 0.9);
            const capMesh = new THREE.Mesh(capGeo, materials.roadMarkingYellow);
            capMesh.position.set(startX, 0.19, startZ);
            roadGroup.add(capMesh);
        }

        createMedian(0, -CONFIG.stopLineDist - 0.5, 0, -CONFIG.spawnDist, true);  // North median
        createMedian(0, CONFIG.stopLineDist + 0.5, 0, CONFIG.spawnDist, true);    // South median
        createMedian(-CONFIG.stopLineDist - 0.5, 0, -CONFIG.spawnDist, 0, false); // West median
        createMedian(CONFIG.stopLineDist + 0.5, 0, CONFIG.spawnDist, 0, false);  // East median

        // 5.5 Road Markings Helper
        const markingsGroup = new THREE.Group();

        function createMarking(w, h, x, z, rotY = 0, mat = materials.roadMarkingWhite) {
            const geo = new THREE.PlaneGeometry(w, h);
            const mesh = new THREE.Mesh(geo, mat);
            mesh.rotation.x = -Math.PI / 2;
            mesh.rotation.z = rotY;
            mesh.position.set(x, 0.015, z);
            mesh.receiveShadow = true;
            markingsGroup.add(mesh);
            return mesh;
        }

        // Dashed Lane Dividers
        function createDashedLanes(startX, startZ, endX, endZ, isVertical) {
            const dashLength = 2.4;
            const gapLength = 2.0;
            const total = dashLength + gapLength;
            if (isVertical) {
                const len = Math.abs(endZ - startZ);
                const count = Math.floor(len / total);
                const dir = Math.sign(endZ - startZ);
                for (let i = 0; i < count; i++) {
                    const z = startZ + dir * (i * total + dashLength / 2);
                    createMarking(0.2, dashLength, startX, z, 0);
                }
            } else {
                const len = Math.abs(endX - startX);
                const count = Math.floor(len / total);
                const dir = Math.sign(endX - startX);
                for (let i = 0; i < count; i++) {
                    const x = startX + dir * (i * total + dashLength / 2);
                    createMarking(dashLength, 0.2, x, startZ, 0);
                }
            }
        }

        const halfMed = CONFIG.medianWidth / 2;
        const lw = CONFIG.laneWidth;

        // North Approach Dividers
        createDashedLanes(-(halfMed + lw), -CONFIG.stopLineDist - 1, -(halfMed + lw), -CONFIG.spawnDist, true);
        createDashedLanes(-(halfMed + lw * 2), -CONFIG.stopLineDist - 1, -(halfMed + lw * 2), -CONFIG.spawnDist, true);
        createDashedLanes((halfMed + lw), -CONFIG.stopLineDist - 1, (halfMed + lw), -CONFIG.spawnDist, true);
        createDashedLanes((halfMed + lw * 2), -CONFIG.stopLineDist - 1, (halfMed + lw * 2), -CONFIG.spawnDist, true);

        // South Approach Dividers
        createDashedLanes(-(halfMed + lw), CONFIG.stopLineDist + 1, -(halfMed + lw), CONFIG.spawnDist, true);
        createDashedLanes(-(halfMed + lw * 2), CONFIG.stopLineDist + 1, -(halfMed + lw * 2), CONFIG.spawnDist, true);
        createDashedLanes((halfMed + lw), CONFIG.stopLineDist + 1, (halfMed + lw), CONFIG.spawnDist, true);
        createDashedLanes((halfMed + lw * 2), CONFIG.stopLineDist + 1, (halfMed + lw * 2), CONFIG.spawnDist, true);

        // West Approach Dividers
        createDashedLanes(-CONFIG.stopLineDist - 1, -(halfMed + lw), -CONFIG.spawnDist, -(halfMed + lw), false);
        createDashedLanes(-CONFIG.stopLineDist - 1, -(halfMed + lw * 2), -CONFIG.spawnDist, -(halfMed + lw * 2), false);
        createDashedLanes(-CONFIG.stopLineDist - 1, (halfMed + lw), -CONFIG.spawnDist, (halfMed + lw), false);
        createDashedLanes(-CONFIG.stopLineDist - 1, (halfMed + lw * 2), -CONFIG.spawnDist, (halfMed + lw * 2), false);

        // East Approach Dividers
        createDashedLanes(CONFIG.stopLineDist + 1, -(halfMed + lw), CONFIG.spawnDist, -(halfMed + lw), false);
        createDashedLanes(CONFIG.stopLineDist + 1, -(halfMed + lw * 2), CONFIG.spawnDist, -(halfMed + lw * 2), false);
        createDashedLanes(CONFIG.stopLineDist + 1, (halfMed + lw), CONFIG.spawnDist, (halfMed + lw), false);
        createDashedLanes(CONFIG.stopLineDist + 1, (halfMed + lw * 2), CONFIG.spawnDist, (halfMed + lw * 2), false);

        // Solid Stop Lines (Across Lane 1 & Lane 2 only; Lane 3 has continuous yield markings)
        const stopLineWidth = lw * 2 + 0.2;
        createMarking(stopLineWidth, 0.7, -(halfMed + lw), -CONFIG.stopLineDist, 0);
        createMarking(stopLineWidth, 0.7, (halfMed + lw), CONFIG.stopLineDist, 0);
        createMarking(0.7, stopLineWidth, -CONFIG.stopLineDist, (halfMed + lw), 0);
        createMarking(0.7, stopLineWidth, CONFIG.stopLineDist, -(halfMed + lw), 0);

        // =========================================================================
        // 5.6 VERIFIED ROAD DIRECTIONAL ARROWS (CHỈ DẪN MẶT ĐƯỜNG CHÍNH XÁC 100%)
        // =========================================================================
        function placeRoadArrow(type, x, z, rotY) {
            let tex = arrowTexStraight;
            if (type === 'left') tex = arrowTexLeft;
            if (type === 'right') tex = arrowTexRight;

            const arrowMat = new THREE.MeshBasicMaterial({ map: tex, transparent: true, opacity: 0.95 });
            const arrowGeo = new THREE.PlaneGeometry(1.6, 3.2);
            const arrowMesh = new THREE.Mesh(arrowGeo, arrowMat);
            arrowMesh.rotation.x = -Math.PI / 2;
            arrowMesh.rotation.z = rotY;
            arrowMesh.position.set(x, 0.02, z);
            markingsGroup.add(arrowMesh);
        }

        // Placement distances: 2 sets of markings per approach (near stop line at 8m, and far at 24m)
        const dNear = 8;
        const dFar = 24;

        // 1. NORTH APPROACH (Driving South towards +Z into intersection)
        // rotY = Math.PI makes arrow point South (+Z) into intersection!
        [dNear, dFar].forEach(dist => {
            placeRoadArrow('left', -(halfMed + lw * 0.5), -CONFIG.stopLineDist - dist, Math.PI);      // Lane 1: Curves Left (East)
            placeRoadArrow('straight', -(halfMed + lw * 1.5), -CONFIG.stopLineDist - dist, Math.PI);  // Lane 2: Points Straight (South)
            placeRoadArrow('right', -(halfMed + lw * 2.5), -CONFIG.stopLineDist - dist, Math.PI);     // Lane 3: Curves Right (West)
        });

        // 2. SOUTH APPROACH (Driving North towards -Z into intersection)
        // rotY = 0 makes arrow point North (-Z) into intersection!
        [dNear, dFar].forEach(dist => {
            placeRoadArrow('left', (halfMed + lw * 0.5), CONFIG.stopLineDist + dist, 0);              // Lane 1: Curves Left (West)
            placeRoadArrow('straight', (halfMed + lw * 1.5), CONFIG.stopLineDist + dist, 0);          // Lane 2: Points Straight (North)
            placeRoadArrow('right', (halfMed + lw * 2.5), CONFIG.stopLineDist + dist, 0);             // Lane 3: Curves Right (East)
        });

        // 3. WEST APPROACH (Driving East towards +X into intersection)
        // rotY = -Math.PI / 2 makes arrow point East (+X) into intersection!
        [dNear, dFar].forEach(dist => {
            placeRoadArrow('left', -CONFIG.stopLineDist - dist, (halfMed + lw * 0.5), -Math.PI / 2);      // Lane 1: Curves Left (North)
            placeRoadArrow('straight', -CONFIG.stopLineDist - dist, (halfMed + lw * 1.5), -Math.PI / 2);  // Lane 2: Points Straight (East)
            placeRoadArrow('right', -CONFIG.stopLineDist - dist, (halfMed + lw * 2.5), -Math.PI / 2);     // Lane 3: Curves Right (South)
        });

        // 4. EAST APPROACH (Driving West towards -X into intersection)
        // rotY = Math.PI / 2 makes arrow point West (-X) into intersection!
        [dNear, dFar].forEach(dist => {
            placeRoadArrow('left', CONFIG.stopLineDist + dist, -(halfMed + lw * 0.5), Math.PI / 2);      // Lane 1: Curves Left (South)
            placeRoadArrow('straight', CONFIG.stopLineDist + dist, -(halfMed + lw * 1.5), Math.PI / 2);  // Lane 2: Points Straight (West)
            placeRoadArrow('right', CONFIG.stopLineDist + dist, -(halfMed + lw * 2.5), Math.PI / 2);     // Lane 3: Curves Right (North)
        });

        // Pedestrian Zebra Crossings at all 4 approaches
        function createZebraCrossing(centerX, centerZ, isHorizontal) {
            const stripesCount = 14;
            const stripeWidth = 0.75;
            const stripeLength = 4.2;
            const spacing = 1.6;

            for (let i = 0; i < stripesCount; i++) {
                const offset = (i - (stripesCount - 1) / 2) * spacing;
                if (isHorizontal) {
                    createMarking(stripeWidth, stripeLength, centerX + offset, centerZ);
                } else {
                    createMarking(stripeLength, stripeWidth, centerX, centerZ + offset);
                }
            }
        }
        createZebraCrossing(0, -CONFIG.stopLineDist + 2.5, true);
        createZebraCrossing(0, CONFIG.stopLineDist - 2.5, true);
        createZebraCrossing(-CONFIG.stopLineDist + 2.5, 0, false);
        createZebraCrossing(CONFIG.stopLineDist - 2.5, 0, false);

        scene.add(roadGroup);
        scene.add(markingsGroup);

        // 5.7 Sidewalks & Decorative City Buildings at 4 Corners
        const environmentGroup = new THREE.Group();

        function createCornerQuadrant(cornerX, cornerZ) {
            const size = 50;
            const geo = new THREE.BoxGeometry(size, 0.35, size);
            const sidewalkMesh = new THREE.Mesh(geo, materials.sidewalk);
            const x = cornerX > 0 ? (totalRoadWidth / 2 + size / 2) : (-totalRoadWidth / 2 - size / 2);
            const z = cornerZ > 0 ? (totalRoadWidth / 2 + size / 2) : (-totalRoadWidth / 2 - size / 2);
            sidewalkMesh.position.set(x, 0.175, z);
            sidewalkMesh.receiveShadow = true;
            sidewalkMesh.castShadow = true;
            environmentGroup.add(sidewalkMesh);

            // Buildings in quadrant
            const buildingGeo = new THREE.BoxGeometry(18, 22 + Math.random() * 18, 18);
            const buildingMat = new THREE.MeshStandardMaterial({
                color: [0x1e293b, 0x334155, 0x1e1b4b, 0x0f172a][Math.floor(Math.random() * 4)],
                roughness: 0.6
            });
            const building = new THREE.Mesh(buildingGeo, buildingMat);
            building.position.set(x + (cornerX > 0 ? 12 : -12), buildingGeo.parameters.height / 2 + 0.35, z + (cornerZ > 0 ? 12 : -12));
            building.castShadow = true;
            building.receiveShadow = true;
            environmentGroup.add(building);

            // Trees along sidewalk
            function createTree(tx, tz) {
                const trunkGeo = new THREE.CylinderGeometry(0.3, 0.45, 2.5, 6);
                const trunkMat = new THREE.MeshStandardMaterial({ color: 0x451a03, roughness: 0.9 });
                const trunk = new THREE.Mesh(trunkGeo, trunkMat);
                trunk.position.set(tx, 1.25 + 0.35, tz);
                trunk.castShadow = true;
                environmentGroup.add(trunk);

                const foliageGeo = new THREE.DodecahedronGeometry(1.6, 1);
                const foliageMat = new THREE.MeshStandardMaterial({ color: 0x166534, roughness: 0.8 });
                const foliage = new THREE.Mesh(foliageGeo, foliageMat);
                foliage.position.set(tx, 3.2 + 0.35, tz);
                foliage.castShadow = true;
                environmentGroup.add(foliage);
            }

            createTree(x + (cornerX > 0 ? -12 : 12), z + (cornerZ > 0 ? -18 : 18));
            createTree(x + (cornerX > 0 ? -18 : 18), z + (cornerZ > 0 ? -12 : 12));
        }

        createCornerQuadrant(-1, -1);
        createCornerQuadrant(1, -1);
        createCornerQuadrant(-1, 1);
        createCornerQuadrant(1, 1);

        scene.add(environmentGroup);

        /* =========================================================================
           6. CỘT ĐÈN TREO CẦN VƯƠN (CANTILEVER GANTRIES) & 6-PHASE CONTROLLER
           ========================================================================= */
        const trafficLights = [];

        function createOverheadGantryPole(cornerX, cornerZ, rotY, approachId) {
            const gantryGroup = new THREE.Group();
            gantryGroup.position.set(cornerX, 0, cornerZ);
            gantryGroup.rotation.y = rotY;

            // Tall steel vertical mast
            const mastGeo = new THREE.CylinderGeometry(0.28, 0.38, 9.5, 12);
            const mast = new THREE.Mesh(mastGeo, materials.metalSteel);
            mast.position.y = 4.75;
            mast.castShadow = true;
            gantryGroup.add(mast);

            // Overhead cantilever arm reaching across all 3 lanes (13m reach)
            const armGeo = new THREE.CylinderGeometry(0.18, 0.24, 12.5, 8);
            const arm = new THREE.Mesh(armGeo, materials.metalSteel);
            arm.rotation.z = Math.PI / 2;
            arm.position.set(-6.2, 8.8, 0);
            arm.castShadow = true;
            gantryGroup.add(arm);

            // Helper to build a 3-light signal head
            function createSignalBox(posX, hasArrowLeft = false, isContinuousRight = false) {
                const boxGeo = new THREE.BoxGeometry(0.85, 2.3, 0.6);
                const box = new THREE.Mesh(boxGeo, materials.housingDark);
                box.position.set(posX, 7.8, 0.2);
                gantryGroup.add(box);

                const sphereGeo = new THREE.SphereGeometry(0.24, 16, 16);

                const redMat = new THREE.MeshStandardMaterial({ color: 0x450a0a, roughness: 0.2 });
                const yellowMat = new THREE.MeshStandardMaterial({ color: 0x451a03, roughness: 0.2 });
                const greenMat = new THREE.MeshStandardMaterial({ color: 0x052e16, roughness: 0.2 });

                const redMesh = new THREE.Mesh(sphereGeo, redMat);
                redMesh.position.set(posX, 8.5, 0.45);
                gantryGroup.add(redMesh);

                const yellowMesh = new THREE.Mesh(sphereGeo, yellowMat);
                yellowMesh.position.set(posX, 7.8, 0.45);
                gantryGroup.add(yellowMesh);

                const greenMesh = new THREE.Mesh(sphereGeo, greenMat);
                greenMesh.position.set(posX, 7.1, 0.45);
                gantryGroup.add(greenMesh);

                // Emissive point light
                const pointLight = new THREE.PointLight(0x000000, 0, 14);
                pointLight.position.set(posX, 7.8, 1.2);
                gantryGroup.add(pointLight);

                return {
                    redMesh: redMesh,
                    yellowMesh: yellowMesh,
                    greenMesh: greenMesh,
                    redMat: redMat,
                    yellowMat: yellowMat,
                    greenMat: greenMat,
                    pointLight: pointLight,
                    isContinuousRight: isContinuousRight,
                    setLight: function (color) {
                        this.redMat.emissive.setHex(0x000000);
                        this.yellowMat.emissive.setHex(0x000000);
                        this.greenMat.emissive.setHex(0x000000);
                        this.redMat.color.setHex(0x450a0a);
                        this.yellowMat.color.setHex(0x451a03);
                        this.greenMat.color.setHex(0x052e16);

                        if (this.isContinuousRight) {
                            // Always Green Right Turn
                            this.greenMat.emissive.setHex(0x10b981);
                            this.greenMat.color.setHex(0x10b981);
                            this.greenMat.emissiveIntensity = 3.0;
                            return;
                        }

                        if (color === 'red') {
                            this.redMat.emissive.setHex(0xff0000);
                            this.redMat.color.setHex(0xff2222);
                            this.redMat.emissiveIntensity = 3.5;
                            this.pointLight.color.setHex(0xff0000);
                            this.pointLight.intensity = 1.2;
                            this.pointLight.position.y = 8.5;
                        } else if (color === 'yellow') {
                            this.yellowMat.emissive.setHex(0xf59e0b);
                            this.yellowMat.color.setHex(0xfbbf24);
                            this.yellowMat.emissiveIntensity = 3.5;
                            this.pointLight.color.setHex(0xf59e0b);
                            this.pointLight.intensity = 1.2;
                            this.pointLight.position.y = 7.8;
                        } else if (color === 'green') {
                            this.greenMat.emissive.setHex(0x10b981);
                            this.greenMat.color.setHex(0x34d399);
                            this.greenMat.emissiveIntensity = 3.5;
                            this.pointLight.color.setHex(0x10b981);
                            this.pointLight.intensity = 1.2;
                            this.pointLight.position.y = 7.1;
                        } else {
                            this.pointLight.intensity = 0;
                        }
                    }
                };
            }

            // Signal Head 1: Above Lane 1 (Left Turn)
            const leftHead = createSignalBox(-9.8, true, false);
            // Signal Head 2: Above Lane 2 (Straight)
            const straightHead = createSignalBox(-6.2, false, false);
            // Signal Head 3: Above Lane 3 (Continuous Right Turn)
            const rightHead = createSignalBox(-2.6, false, true);
            rightHead.setLight('green');

            scene.add(gantryGroup);

            const controller = {
                approachId: approachId,
                leftHead: leftHead,
                straightHead: straightHead,
                rightHead: rightHead,
            };

            trafficLights.push(controller);
            return controller;
        }

        // Place Cantilever Poles at 4 approaches
        const halfRoad = totalRoadWidth / 2 + 1.5;
        createOverheadGantryPole(-halfRoad, -CONFIG.stopLineDist - 2, 0, 'NS_NORTH');
        createOverheadGantryPole(halfRoad, CONFIG.stopLineDist + 2, Math.PI, 'NS_SOUTH');
        createOverheadGantryPole(-CONFIG.stopLineDist - 2, halfRoad, -Math.PI / 2, 'EW_WEST');
        createOverheadGantryPole(CONFIG.stopLineDist + 2, -halfRoad, Math.PI / 2, 'EW_EAST');

        /* =========================================================================
           7. VEHICLE FACTORY & PROCEDURAL 3D MODELS
           ========================================================================= */
        const CAR_PALETTE = [
            0xff5500, // Tech Orange
            0x3b82f6, // Electric Blue
            0x10b981, // Emerald Green
            0xef4444, // Crimson Red
            0x8b5cf6, // Violet
            0xf59e0b, // Amber
            0xf8fafc, // Pearl White
            0x0f172a, // Obsidian Black
            0x64748b, // Graphite Gray
            0x06b6d4, // Cyan
        ];

        function createVehicleMesh(type = 'sedan', colorHex = 0xff5500) {
            const vehicleGroup = new THREE.Group();
            const bodyMat = new THREE.MeshStandardMaterial({
                color: colorHex,
                roughness: 0.35,
                metalness: 0.4
            });

            let length = 4.2;
            let width = 1.95;
            let height = 1.4;

            if (type === 'suv') {
                length = 4.6;
                width = 2.05;
                height = 1.7;

                const lowerGeo = new THREE.BoxGeometry(width, 0.85, length);
                const lowerMesh = new THREE.Mesh(lowerGeo, bodyMat);
                lowerMesh.position.set(0, 0.7, 0);
                lowerMesh.castShadow = true;
                vehicleGroup.add(lowerMesh);

                const cabinGeo = new THREE.BoxGeometry(width * 0.9, 0.8, length * 0.62);
                const cabinMesh = new THREE.Mesh(cabinGeo, materials.housingDark);
                cabinMesh.position.set(0, 1.45, -0.2);
                cabinMesh.castShadow = true;
                vehicleGroup.add(cabinMesh);
            } else if (type === 'truck') {
                length = 5.6;
                width = 2.15;
                height = 2.3;

                const cabGeo = new THREE.BoxGeometry(width, 1.5, 1.8);
                const cabMesh = new THREE.Mesh(cabGeo, bodyMat);
                cabMesh.position.set(0, 1.15, 1.7);
                cabMesh.castShadow = true;
                vehicleGroup.add(cabMesh);

                const cargoMat = new THREE.MeshStandardMaterial({ color: 0x94a3b8, roughness: 0.5 });
                const cargoGeo = new THREE.BoxGeometry(width * 1.05, 2.1, 3.6);
                const cargoMesh = new THREE.Mesh(cargoGeo, cargoMat);
                cargoMesh.position.set(0, 1.55, -0.9);
                cargoMesh.castShadow = true;
                vehicleGroup.add(cargoMesh);
            } else {
                // Sedan
                length = 4.2;
                width = 1.9;
                height = 1.35;

                const lowerGeo = new THREE.BoxGeometry(width, 0.7, length);
                const lowerMesh = new THREE.Mesh(lowerGeo, bodyMat);
                lowerMesh.position.set(0, 0.6, 0);
                lowerMesh.castShadow = true;
                vehicleGroup.add(lowerMesh);

                const cabinGeo = new THREE.BoxGeometry(width * 0.88, 0.7, length * 0.52);
                const cabinMesh = new THREE.Mesh(cabinGeo, materials.housingDark);
                cabinMesh.position.set(0, 1.25, -0.15);
                cabinMesh.castShadow = true;
                vehicleGroup.add(cabinMesh);
            }

            // Wheels
            const wheelGeo = new THREE.CylinderGeometry(0.36, 0.36, 0.28, 14);
            wheelGeo.rotateZ(Math.PI / 2);
            const wheelOffsets = [
                { x: width / 2 + 0.08, z: length * 0.32 },
                { x: -width / 2 - 0.08, z: length * 0.32 },
                { x: width / 2 + 0.08, z: -length * 0.32 },
                { x: -width / 2 - 0.08, z: -length * 0.32 },
            ];

            wheelOffsets.forEach(pos => {
                const wheelMesh = new THREE.Mesh(wheelGeo, materials.wheelRubber);
                wheelMesh.position.set(pos.x, 0.36, pos.z);
                wheelMesh.castShadow = true;
                vehicleGroup.add(wheelMesh);
            });

            // Headlights
            const hlGeo = new THREE.BoxGeometry(0.32, 0.18, 0.08);
            const hlL = new THREE.Mesh(hlGeo, materials.headlightOn);
            hlL.position.set(-width * 0.35, 0.65, length / 2 + 0.02);
            vehicleGroup.add(hlL);

            const hlR = new THREE.Mesh(hlGeo, materials.headlightOn);
            hlR.position.set(width * 0.35, 0.65, length / 2 + 0.02);
            vehicleGroup.add(hlR);

            // Taillights
            const taillightMat = materials.taillightOff.clone();
            const tlGeo = new THREE.BoxGeometry(0.32, 0.18, 0.08);

            const tlL = new THREE.Mesh(tlGeo, taillightMat);
            tlL.position.set(-width * 0.35, 0.65, -length / 2 - 0.02);
            vehicleGroup.add(tlL);

            const tlR = new THREE.Mesh(tlGeo, taillightMat);
            tlR.position.set(width * 0.35, 0.65, -length / 2 - 0.02);
            vehicleGroup.add(tlR);

            return {
                mesh: vehicleGroup,
                length: length,
                width: width,
                height: height,
                taillightMat: taillightMat,
            };
        }

        /* =========================================================================
           8. MULTI-LANE VEHICLE AGENTS & KINEMATICS (ALL GROUND INTERSECTION)
           ========================================================================= */
        const activeVehicles = [];

        class MultiLaneVehicle {
            constructor(approach, laneType) {
                this.approach = approach;   // 'NORTH', 'SOUTH', 'WEST', 'EAST'
                this.laneType = laneType;   // 'LEFT', 'STRAIGHT', 'RIGHT'

                const types = ['sedan', 'sedan', 'suv', 'truck'];
                const selectedType = types[Math.floor(Math.random() * types.length)];
                const selectedColor = CAR_PALETTE[Math.floor(Math.random() * CAR_PALETTE.length)];

                const vData = createVehicleMesh(selectedType, selectedColor);
                this.mesh = vData.mesh;
                this.length = vData.length;
                this.taillightMat = vData.taillightMat;

                this.speed = CONFIG.baseCarSpeed * (0.85 + Math.random() * 0.25);
                this.maxSpeed = this.speed;
                this.progress = 0;
                this.isTurning = false;
                this.turnProgress = 0;
                this.hasPassedIntersection = false;
                this.waitTime = 0;
                this.isBraking = false;

                this.initSpawnPosition();
                scene.add(this.mesh);
            }

            initSpawnPosition() {
                const halfMed = CONFIG.medianWidth / 2;
                const lw = CONFIG.laneWidth;

                // Determine lane offset from center median
                let laneOffset = halfMed + lw * 0.5; // Lane 1: Left
                if (this.laneType === 'STRAIGHT') laneOffset = halfMed + lw * 1.5; // Lane 2: Straight
                if (this.laneType === 'RIGHT') laneOffset = halfMed + lw * 2.5;    // Lane 3: Right

                if (this.approach === 'NORTH') {
                    this.x = -laneOffset;
                    this.z = -CONFIG.spawnDist;
                    this.rotY = 0; // Moving South (+Z)
                } else if (this.approach === 'SOUTH') {
                    this.x = laneOffset;
                    this.z = CONFIG.spawnDist;
                    this.rotY = Math.PI; // Moving North (-Z)
                } else if (this.approach === 'WEST') {
                    this.x = -CONFIG.spawnDist;
                    this.z = laneOffset;
                    this.rotY = Math.PI / 2; // Moving East (+X)
                } else if (this.approach === 'EAST') {
                    this.x = CONFIG.spawnDist;
                    this.z = -laneOffset;
                    this.rotY = -Math.PI / 2; // Moving West (-X)
                }

                this.mesh.position.set(this.x, 0, this.z);
                this.mesh.rotation.set(0, this.rotY, 0);
            }

            update(delta, leaderCar, isStraightGreen, isLeftGreen, isRushHour) {
                let targetSpeed = this.maxSpeed;

                if (isRushHour) {
                    targetSpeed *= 0.8;
                }

                // Distance to stop line
                let distToStopLine = 999;
                let hasPassedStop = false;

                if (this.approach === 'NORTH') {
                    distToStopLine = -CONFIG.stopLineDist - this.z;
                    hasPassedStop = this.z > -CONFIG.stopLineDist;
                } else if (this.approach === 'SOUTH') {
                    distToStopLine = this.z - CONFIG.stopLineDist;
                    hasPassedStop = this.z < CONFIG.stopLineDist;
                } else if (this.approach === 'WEST') {
                    distToStopLine = -CONFIG.stopLineDist - this.x;
                    hasPassedStop = this.x > -CONFIG.stopLineDist;
                } else if (this.approach === 'EAST') {
                    distToStopLine = this.x - CONFIG.stopLineDist;
                    hasPassedStop = this.x < CONFIG.stopLineDist;
                }

                // Traffic Light Check (Right-turn lane NEVER stops for lights!)
                if (this.laneType !== 'RIGHT' && !hasPassedStop && distToStopLine > 0 && distToStopLine < CONFIG.slowDownDist) {
                    let canGo = false;
                    if (this.laneType === 'STRAIGHT' && isStraightGreen) canGo = true;
                    if (this.laneType === 'LEFT' && isLeftGreen) canGo = true;

                    if (!canGo) {
                        const stopRatio = Math.max(0, (distToStopLine - 2.5) / (CONFIG.slowDownDist - 2.5));
                        targetSpeed = Math.min(targetSpeed, this.maxSpeed * stopRatio * 0.8);
                        if (distToStopLine < 3.2) targetSpeed = 0;
                    }
                }

                // Car-following Safety Model (Leader Car ahead in same lane)
                if (leaderCar) {
                    let gap = 999;
                    if (this.approach === 'NORTH') gap = leaderCar.z - this.z - this.length;
                    else if (this.approach === 'SOUTH') gap = this.z - leaderCar.z - this.length;
                    else if (this.approach === 'WEST') gap = leaderCar.x - this.x - this.length;
                    else if (this.approach === 'EAST') gap = this.x - leaderCar.x - this.length;

                    if (gap < CONFIG.safeFollowingDist * 4.5) {
                        if (gap <= CONFIG.safeFollowingDist) {
                            targetSpeed = 0;
                        } else {
                            const bufferRatio = (gap - CONFIG.safeFollowingDist) / (CONFIG.safeFollowingDist * 3.5);
                            targetSpeed = Math.min(targetSpeed, leaderCar.speed * Math.max(0.1, bufferRatio));
                        }
                    }
                }

                // Acceleration & braking physics
                if (this.speed < targetSpeed) {
                    this.speed = Math.min(targetSpeed, this.speed + CONFIG.acceleration * delta);
                    this.isBraking = false;
                } else if (this.speed > targetSpeed) {
                    this.speed = Math.max(targetSpeed, this.speed - CONFIG.deceleration * delta);
                    this.isBraking = true;
                }

                if (this.speed < 1.0) {
                    this.waitTime += delta;
                    this.isBraking = true;
                }

                // Taillight glow update
                if (this.isBraking || this.speed < 2.0) {
                    this.taillightMat.emissive.setHex(0xff0000);
                    this.taillightMat.emissiveIntensity = 3.5;
                } else {
                    this.taillightMat.emissive.setHex(0x000000);
                    this.taillightMat.emissiveIntensity = 0;
                }

                const distMoved = this.speed * delta;

                // MOTION EXECUTION

                // CASE A: STRAIGHT LANE (GROUND)
                if (this.laneType === 'STRAIGHT') {
                    if (this.approach === 'NORTH') this.z += distMoved;
                    else if (this.approach === 'SOUTH') this.z -= distMoved;
                    else if (this.approach === 'WEST') this.x += distMoved;
                    else if (this.approach === 'EAST') this.x -= distMoved;

                    if (!this.hasPassedIntersection && (Math.abs(this.x) < 5 && Math.abs(this.z) < 5)) {
                        this.hasPassedIntersection = true;
                        STATE.carsPassedStraight++;
                        STATE.totalCarsMeasured++;
                        STATE.totalWaitTime += this.waitTime;
                    }

                    this.mesh.position.set(this.x, 0, this.z);
                    this.mesh.rotation.set(0, this.rotY, 0);
                    return;
                }

                // CASE B: RIGHT TURN (Continuous Arc)
                if (this.laneType === 'RIGHT') {
                    if (!this.isTurning && hasPassedStop) {
                        this.isTurning = true;
                        this.turnProgress = 0;
                    }

                    if (this.isTurning && this.turnProgress < 1.0) {
                        this.turnProgress += (distMoved / 14.0);
                        const t = Math.min(1.0, this.turnProgress);

                        // 90 degree smooth arc around corner
                        if (this.approach === 'NORTH') {
                            const angle = 0 + (Math.PI / 2) * t;
                            this.x = -14.5 + Math.cos(angle) * 4.5;
                            this.z = -14.5 + Math.sin(angle) * 4.5;
                            this.rotY = -angle;
                        } else if (this.approach === 'SOUTH') {
                            const angle = Math.PI + (Math.PI / 2) * t;
                            this.x = 14.5 + Math.cos(angle) * 4.5;
                            this.z = 14.5 + Math.sin(angle) * 4.5;
                            this.rotY = Math.PI - (Math.PI / 2) * t;
                        } else if (this.approach === 'WEST') {
                            const angle = -Math.PI / 2 + (Math.PI / 2) * t;
                            this.x = -14.5 + Math.cos(angle) * 4.5;
                            this.z = 14.5 + Math.sin(angle) * 4.5;
                            this.rotY = Math.PI / 2 - (Math.PI / 2) * t;
                        } else if (this.approach === 'EAST') {
                            const angle = Math.PI / 2 + (Math.PI / 2) * t;
                            this.x = 14.5 + Math.cos(angle) * 4.5;
                            this.z = -14.5 + Math.sin(angle) * 4.5;
                            this.rotY = -Math.PI / 2 - (Math.PI / 2) * t;
                        }
                    } else if (this.isTurning) {
                        // Cruising on exit lane
                        if (this.approach === 'NORTH') this.x -= distMoved;
                        else if (this.approach === 'SOUTH') this.x += distMoved;
                        else if (this.approach === 'WEST') this.z += distMoved;
                        else if (this.approach === 'EAST') this.z -= distMoved;
                    } else {
                        // Approaching stop line
                        if (this.approach === 'NORTH') this.z += distMoved;
                        else if (this.approach === 'SOUTH') this.z -= distMoved;
                        else if (this.approach === 'WEST') this.x += distMoved;
                        else if (this.approach === 'EAST') this.x -= distMoved;
                    }

                    if (!this.hasPassedIntersection && this.turnProgress > 0.5) {
                        this.hasPassedIntersection = true;
                        STATE.carsPassedTurns++;
                    }

                    this.mesh.position.set(this.x, 0, this.z);
                    this.mesh.rotation.set(0, this.rotY, 0);
                    return;
                }

                // CASE C: LEFT TURN (Controlled Bezier Curve)
                if (this.laneType === 'LEFT') {
                    if (!this.isTurning && hasPassedStop && isLeftGreen) {
                        this.isTurning = true;
                        this.turnProgress = 0;
                    }

                    if (this.isTurning && this.turnProgress < 1.0) {
                        this.turnProgress += (distMoved / 22.0);
                        const t = Math.min(1.0, this.turnProgress);

                        const halfMed = CONFIG.medianWidth / 2;
                        const lw = CONFIG.laneWidth;

                        if (this.approach === 'NORTH') {
                            // Turns Eastbound (+X)
                            const p0 = { x: -(halfMed + lw * 0.5), z: -CONFIG.stopLineDist };
                            const p1 = { x: -(halfMed + lw * 0.5), z: (halfMed + lw * 0.5) };
                            const p2 = { x: CONFIG.stopLineDist, z: (halfMed + lw * 0.5) };

                            this.x = (1 - t) * (1 - t) * p0.x + 2 * (1 - t) * t * p1.x + t * t * p2.x;
                            this.z = (1 - t) * (1 - t) * p0.z + 2 * (1 - t) * t * p1.z + t * t * p2.z;
                            this.rotY = (Math.PI / 2) * t;
                        } else if (this.approach === 'SOUTH') {
                            // Turns Westbound (-X)
                            const p0 = { x: (halfMed + lw * 0.5), z: CONFIG.stopLineDist };
                            const p1 = { x: (halfMed + lw * 0.5), z: -(halfMed + lw * 0.5) };
                            const p2 = { x: -CONFIG.stopLineDist, z: -(halfMed + lw * 0.5) };

                            this.x = (1 - t) * (1 - t) * p0.x + 2 * (1 - t) * t * p1.x + t * t * p2.x;
                            this.z = (1 - t) * (1 - t) * p0.z + 2 * (1 - t) * t * p1.z + t * t * p2.z;
                            this.rotY = Math.PI + (Math.PI / 2) * t;
                        } else if (this.approach === 'WEST') {
                            // Turns Northbound (-Z)
                            const p0 = { x: -CONFIG.stopLineDist, z: (halfMed + lw * 0.5) };
                            const p1 = { x: -(halfMed + lw * 0.5), z: (halfMed + lw * 0.5) };
                            const p2 = { x: -(halfMed + lw * 0.5), z: -CONFIG.stopLineDist };

                            this.x = (1 - t) * (1 - t) * p0.x + 2 * (1 - t) * t * p1.x + t * t * p2.x;
                            this.z = (1 - t) * (1 - t) * p0.z + 2 * (1 - t) * t * p1.z + t * t * p2.z;
                            this.rotY = Math.PI / 2 + (Math.PI / 2) * t;
                        } else if (this.approach === 'EAST') {
                            // Turns Southbound (+Z)
                            const p0 = { x: CONFIG.stopLineDist, z: -(halfMed + lw * 0.5) };
                            const p1 = { x: (halfMed + lw * 0.5), z: -(halfMed + lw * 0.5) };
                            const p2 = { x: (halfMed + lw * 0.5), z: CONFIG.stopLineDist };

                            this.x = (1 - t) * (1 - t) * p0.x + 2 * (1 - t) * t * p1.x + t * t * p2.x;
                            this.z = (1 - t) * (1 - t) * p0.z + 2 * (1 - t) * t * p1.z + t * t * p2.z;
                            this.rotY = -Math.PI / 2 + (Math.PI / 2) * t;
                        }
                    } else if (this.isTurning) {
                        // Cruising on exit road
                        if (this.approach === 'NORTH') this.x += distMoved;
                        else if (this.approach === 'SOUTH') this.x -= distMoved;
                        else if (this.approach === 'WEST') this.z -= distMoved;
                        else if (this.approach === 'EAST') this.z += distMoved;
                    } else {
                        // Approaching stop line
                        if (this.approach === 'NORTH') this.z += distMoved;
                        else if (this.approach === 'SOUTH') this.z -= distMoved;
                        else if (this.approach === 'WEST') this.x += distMoved;
                        else if (this.approach === 'EAST') this.x -= distMoved;
                    }

                    if (!this.hasPassedIntersection && this.turnProgress > 0.5) {
                        this.hasPassedIntersection = true;
                        STATE.carsPassedTurns++;
                        STATE.totalCarsMeasured++;
                        STATE.totalWaitTime += this.waitTime;
                    }

                    this.mesh.position.set(this.x, 0, this.z);
                    this.mesh.rotation.set(0, this.rotY, 0);
                }
            }

            destroy() {
                scene.remove(this.mesh);
            }
        }

        /* =========================================================================
           9. VEHICLE SPAWNER & QUEUE MANAGEMENT
           ========================================================================= */
        const approaches = ['NORTH', 'SOUTH', 'WEST', 'EAST'];
        const laneTypes = ['LEFT', 'STRAIGHT', 'RIGHT'];
        const spawnTimers = {};

        approaches.forEach(app => {
            spawnTimers[app] = { LEFT: 0, STRAIGHT: 0, RIGHT: 0 };
        });

        function spawnVehicles(delta) {
            let baseInterval = STATE.spawnIntervals[STATE.densityLevel - 1];
            if (STATE.isRushHour) {
                baseInterval *= 0.32; // 3.5x vehicle spawn frequency
            }

            approaches.forEach(app => {
                laneTypes.forEach(lane => {
                    spawnTimers[app][lane] += delta;

                    const interval = baseInterval * (0.8 + Math.random() * 0.5);

                    if (spawnTimers[app][lane] >= interval) {
                        // Check if spawn zone is clear
                        const canSpawn = !activeVehicles.some(v => {
                            if (v.approach !== app || v.laneType !== lane) return false;
                            if (app === 'NORTH') return v.z < -CONFIG.spawnDist + 9;
                            if (app === 'SOUTH') return v.z > CONFIG.spawnDist - 9;
                            if (app === 'WEST') return v.x < -CONFIG.spawnDist + 9;
                            if (app === 'EAST') return v.x > CONFIG.spawnDist - 9;
                            return false;
                        });

                        if (canSpawn) {
                            const newVehicle = new MultiLaneVehicle(app, lane);
                            activeVehicles.push(newVehicle);
                            spawnTimers[app][lane] = 0;
                        }
                    }
                });
            });
        }

        function updateVehicles(delta) {
            let nsStraightGreen = (STATE.phase === 0);
            let nsLeftGreen = (STATE.phase === 2);
            let ewStraightGreen = (STATE.phase === 4);
            let ewLeftGreen = (STATE.phase === 6);

            if (STATE.isEmergencyYellow) {
                nsStraightGreen = false;
                nsLeftGreen = false;
                ewStraightGreen = false;
                ewLeftGreen = false;
            }

            let waitingCars = 0;
            let queuePerApproach = { NORTH: 0, SOUTH: 0, WEST: 0, EAST: 0 };

            for (let i = activeVehicles.length - 1; i >= 0; i--) {
                const v = activeVehicles[i];

                let leaderCar = null;
                let minGap = 999;

                for (let j = 0; j < activeVehicles.length; j++) {
                    if (i === j) continue;
                    const other = activeVehicles[j];
                    if (other.approach === v.approach && other.laneType === v.laneType) {
                        let dist = 999;
                        if (v.approach === 'NORTH' && other.z > v.z) dist = other.z - v.z;
                        if (v.approach === 'SOUTH' && other.z < v.z) dist = v.z - other.z;
                        if (v.approach === 'WEST' && other.x > v.x) dist = other.x - v.x;
                        if (v.approach === 'EAST' && other.x < v.x) dist = v.x - other.x;

                        if (dist > 0 && dist < minGap) {
                            minGap = dist;
                            leaderCar = other;
                        }
                    }
                }

                const isStraightG = (v.approach === 'NORTH' || v.approach === 'SOUTH') ? nsStraightGreen : ewStraightGreen;
                const isLeftG = (v.approach === 'NORTH' || v.approach === 'SOUTH') ? nsLeftGreen : ewLeftGreen;

                v.update(delta, leaderCar, isStraightG, isLeftG, STATE.isRushHour);

                if (v.speed < 1.0 && !v.hasPassedIntersection) {
                    waitingCars++;
                    queuePerApproach[v.approach]++;
                }

                let shouldDespawn = false;
                if (v.approach === 'NORTH' && v.z > CONFIG.despawnDist) shouldDespawn = true;
                if (v.approach === 'SOUTH' && v.z < -CONFIG.despawnDist) shouldDespawn = true;
                if (v.approach === 'WEST' && v.x > CONFIG.despawnDist) shouldDespawn = true;
                if (v.approach === 'EAST' && v.x < -CONFIG.despawnDist) shouldDespawn = true;

                if (Math.abs(v.x) > CONFIG.despawnDist || Math.abs(v.z) > CONFIG.despawnDist) shouldDespawn = true;

                if (shouldDespawn) {
                    v.destroy();
                    activeVehicles.splice(i, 1);
                }
            }

            STATE.queuedCarsCount = waitingCars;

            // Congestion Alert Banner check
            const maxQueue = Math.max(queuePerApproach.NORTH, queuePerApproach.SOUTH, queuePerApproach.WEST, queuePerApproach.EAST);
            const alertBanner = document.getElementById('congestion-alert-banner');
            const alertDir = document.getElementById('alert-direction');
            const alertCount = document.getElementById('alert-queue-count');

            if (maxQueue >= 5 || (STATE.isRushHour && maxQueue >= 4)) {
                let worstApproach = 'BẮC - NAM';
                if (queuePerApproach.WEST > queuePerApproach.NORTH || queuePerApproach.EAST > queuePerApproach.NORTH) {
                    worstApproach = 'ĐÔNG - TÂY';
                }
                alertDir.textContent = `Ùn Tắc Nghiêm Trọng Trục ${worstApproach}`;
                alertCount.textContent = maxQueue;
                alertBanner.classList.remove('opacity-0', '-translate-y-4');
                alertBanner.classList.add('opacity-100', 'translate-y-0');
            } else {
                alertBanner.classList.add('opacity-0', '-translate-y-4');
                alertBanner.classList.remove('opacity-100', 'translate-y-0');
            }
        }

        /* =========================================================================
           10. TRAFFIC LIGHT STATE MACHINE & 6-PHASE CYCLE
           ========================================================================= */
        function updateTrafficLights(delta) {
            if (STATE.isEmergencyYellow) {
                STATE.emergencyBlinkTimer += delta;
                if (STATE.emergencyBlinkTimer >= 0.5) {
                    STATE.emergencyBlinkTimer = 0;
                    STATE.emergencyBlinkState = !STATE.emergencyBlinkState;
                    trafficLights.forEach(tl => {
                        tl.straightHead.setLight(STATE.emergencyBlinkState ? 'yellow' : 'off');
                        tl.leftHead.setLight(STATE.emergencyBlinkState ? 'yellow' : 'off');
                    });
                }
                return;
            }

            STATE.phaseTimeLeft -= delta;

            if (STATE.phaseTimeLeft <= 0) {
                STATE.phase = (STATE.phase + 1) % 8;

                switch (STATE.phase) {
                    case 0: STATE.phaseTimeLeft = STATE.straightDuration; break; // NS Straight Green
                    case 1: STATE.phaseTimeLeft = STATE.yellowDuration; break;   // NS Straight Yellow
                    case 2: STATE.phaseTimeLeft = STATE.turnDuration; break;     // NS Left Green
                    case 3: STATE.phaseTimeLeft = STATE.allRedDuration; break;   // All Red 1
                    case 4: STATE.phaseTimeLeft = STATE.straightDuration; break; // EW Straight Green
                    case 5: STATE.phaseTimeLeft = STATE.yellowDuration; break;   // EW Straight Yellow
                    case 6: STATE.phaseTimeLeft = STATE.turnDuration; break;     // EW Left Green
                    case 7: STATE.phaseTimeLeft = STATE.allRedDuration; break;   // All Red 2
                }
            }

            trafficLights.forEach(tl => {
                const isNS = tl.approachId.startsWith('NS');

                if (isNS) {
                    if (STATE.phase === 0) { // NS Straight Green
                        tl.straightHead.setLight('green');
                        tl.leftHead.setLight('red');
                    } else if (STATE.phase === 1) { // NS Straight Yellow
                        tl.straightHead.setLight('yellow');
                        tl.leftHead.setLight('red');
                    } else if (STATE.phase === 2) { // NS Left Turn Green
                        tl.straightHead.setLight('red');
                        tl.leftHead.setLight('green');
                    } else { // NS Red
                        tl.straightHead.setLight('red');
                        tl.leftHead.setLight('red');
                    }
                } else {
                    // EW approaches
                    if (STATE.phase === 4) { // EW Straight Green
                        tl.straightHead.setLight('green');
                        tl.leftHead.setLight('red');
                    } else if (STATE.phase === 5) { // EW Straight Yellow
                        tl.straightHead.setLight('yellow');
                        tl.leftHead.setLight('red');
                    } else if (STATE.phase === 6) { // EW Left Turn Green
                        tl.straightHead.setLight('red');
                        tl.leftHead.setLight('green');
                    } else { // EW Red
                        tl.straightHead.setLight('red');
                        tl.leftHead.setLight('red');
                    }
                }
            });
        }

        /* =========================================================================
           11. CAMERA PRESETS & SMOOTH TRANSITIONS
           ========================================================================= */
        const CAM_PRESETS = {
            ISO: { pos: new THREE.Vector3(44, 34, 46), target: new THREE.Vector3(0, 0, 0) },
            LEFT_TURN: { pos: new THREE.Vector3(-12, 12, -24), target: new THREE.Vector3(3, 0, 3) },
            RIGHT_TURN: { pos: new THREE.Vector3(-22, 10, -20), target: new THREE.Vector3(-9, 0, -9) },
            TOP: { pos: new THREE.Vector3(0, 92, 0.01), target: new THREE.Vector3(0, 0, 0) },
            STREET: { pos: new THREE.Vector3(22, 2.8, 22), target: new THREE.Vector3(0, 1.2, 0) },
        };

        let isTransitioningCam = false;
        let targetCamPos = CAM_PRESETS.ISO.pos.clone();
        let targetCamTarget = CAM_PRESETS.ISO.target.clone();

        function setCameraView(presetKey, activeBtnId) {
            const p = CAM_PRESETS[presetKey];
            if (!p) return;
            targetCamPos.copy(p.pos);
            targetCamTarget.copy(p.target);
            isTransitioningCam = true;

            ['cam-iso', 'cam-left-turn', 'cam-right-turn', 'cam-top', 'cam-street'].forEach(id => {
                const btn = document.getElementById(id);
                if (btn) {
                    if (id === activeBtnId) {
                        btn.className = 'glass-button px-2.5 py-1.5 rounded-lg text-xs font-semibold flex items-center gap-1.5 text-[#FF7A00] bg-white/10';
                    } else {
                        btn.className = 'glass-button px-2.5 py-1.5 rounded-lg text-xs font-semibold flex items-center gap-1.5 text-slate-400 hover:text-white';
                    }
                }
            });
        }

        function updateCameraTransition(delta) {
            if (!isTransitioningCam) return;
            camera.position.lerp(targetCamPos, delta * 4.5);
            controls.target.lerp(targetCamTarget, delta * 4.5);
            if (camera.position.distanceTo(targetCamPos) < 0.25 && controls.target.distanceTo(targetCamTarget) < 0.25) {
                camera.position.copy(targetCamPos);
                controls.target.copy(targetCamTarget);
                isTransitioningCam = false;
            }
        }

        window.setCameraView = setCameraView;

        /* =========================================================================
           12. USER INTERFACE & TELEMETRY DASHBOARD
           ========================================================================= */
        const ui = {};

        function initUI() {
            ui.phaseName = document.getElementById('current-phase-name');
            ui.timerNS = document.getElementById('timer-ns');
            ui.timerEW = document.getElementById('timer-ew');
            ui.labelNS = document.getElementById('label-ns-status');
            ui.labelEW = document.getElementById('label-ew-status');
            ui.subNSLeft = document.getElementById('sub-ns-left');
            ui.subNSStraight = document.getElementById('sub-ns-straight');
            ui.subEWLeft = document.getElementById('sub-ew-left');
            ui.subEWStraight = document.getElementById('sub-ew-straight');
            ui.cardNS = document.getElementById('card-ns');
            ui.cardEW = document.getElementById('card-ew');

            ui.statStraight = document.getElementById('stat-straight');
            ui.statTurns = document.getElementById('stat-turns');
            ui.statQueue = document.getElementById('stat-queue');
            ui.statCongestion = document.getElementById('stat-congestion');
            ui.fpsBadge = document.getElementById('fps-badge');

            ui.btnRushHour = document.getElementById('btn-rush-hour');
            ui.badgeRushStatus = document.getElementById('badge-rush-status');

            ui.btnRushHour.addEventListener('click', toggleRushHour);

            document.getElementById('cam-iso').addEventListener('click', () => setCameraView('ISO', 'cam-iso'));
            document.getElementById('cam-left-turn').addEventListener('click', () => setCameraView('LEFT_TURN', 'cam-left-turn'));
            document.getElementById('cam-right-turn').addEventListener('click', () => setCameraView('RIGHT_TURN', 'cam-right-turn'));
            document.getElementById('cam-top').addEventListener('click', () => setCameraView('TOP', 'cam-top'));
            document.getElementById('cam-street').addEventListener('click', () => setCameraView('STREET', 'cam-street'));

            // Sliders
            const sStraight = document.getElementById('slider-straight');
            const vStraight = document.getElementById('val-straight');
            sStraight.addEventListener('input', e => {
                STATE.straightDuration = parseInt(e.target.value);
                vStraight.textContent = `${STATE.straightDuration}s`;
            });

            const sTurn = document.getElementById('slider-turn');
            const vTurn = document.getElementById('val-turn');
            sTurn.addEventListener('input', e => {
                STATE.turnDuration = parseInt(e.target.value);
                vTurn.textContent = `${STATE.turnDuration}s`;
            });

            const sDensity = document.getElementById('slider-density');
            const vDensity = document.getElementById('val-density');
            const densityLabels = ['Thưa', 'Bình Thường', 'Đông Đúc', 'Cực Đông'];
            sDensity.addEventListener('input', e => {
                STATE.densityLevel = parseInt(e.target.value);
                vDensity.textContent = densityLabels[STATE.densityLevel - 1];
            });

            // Speed buttons
            document.querySelectorAll('.btn-speed').forEach(btn => {
                btn.addEventListener('click', () => {
                    const sp = parseFloat(btn.dataset.speed);
                    STATE.simSpeed = sp;
                    document.getElementById('val-speed').textContent = `${sp}x`;
                    document.querySelectorAll('.btn-speed').forEach(b => {
                        b.className = 'btn-speed glass-button py-1 rounded-lg text-xs font-semibold text-slate-400 hover:text-white';
                    });
                    btn.className = 'btn-speed glass-button py-1 rounded-lg text-xs font-semibold text-[#FF7A00] bg-white/10';
                });
            });

            const btnPause = document.getElementById('btn-pause-sim');
            btnPause.addEventListener('click', () => {
                STATE.isPaused = !STATE.isPaused;
                btnPause.innerHTML = STATE.isPaused ? '<i class="fa-solid fa-play"></i>' : '<i class="fa-solid fa-pause"></i>';
                btnPause.classList.toggle('text-emerald-400', STATE.isPaused);
                btnPause.classList.toggle('text-amber-400', !STATE.isPaused);
            });

            document.getElementById('btn-force-switch').addEventListener('click', () => {
                STATE.phaseTimeLeft = 0;
            });

            const btnFlash = document.getElementById('btn-emergency-flash');
            btnFlash.addEventListener('click', () => {
                STATE.isEmergencyYellow = !STATE.isEmergencyYellow;
                document.getElementById('text-flash-btn').textContent = STATE.isEmergencyYellow ? 'Tắt Chớp Vàng' : 'Chớp Vàng';
                btnFlash.classList.toggle('bg-amber-500/40', STATE.isEmergencyYellow);
            });

            document.getElementById('btn-clear-cars').addEventListener('click', () => {
                activeVehicles.forEach(v => v.destroy());
                activeVehicles.length = 0;
                STATE.queuedCarsCount = 0;
            });

            const btnSidebar = document.getElementById('btn-toggle-sidebar');
            const sidebar = document.getElementById('control-sidebar');
            btnSidebar.addEventListener('click', () => {
                sidebar.classList.toggle('hidden');
            });

            // Keyboard shortcuts
            window.addEventListener('keydown', e => {
                if (e.code === 'Space') {
                    e.preventDefault();
                    btnPause.click();
                } else if (e.code === 'Digit1') setCameraView('ISO', 'cam-iso');
                else if (e.code === 'Digit2') setCameraView('LEFT_TURN', 'cam-left-turn');
                else if (e.code === 'Digit3') setCameraView('RIGHT_TURN', 'cam-right-turn');
                else if (e.code === 'Digit4') setCameraView('TOP', 'cam-top');
                else if (e.code === 'Digit5') setCameraView('STREET', 'cam-street');
                else if (e.key === 'r' || e.key === 'R') toggleRushHour();
                else if (e.key === 'f' || e.key === 'F') STATE.phaseTimeLeft = 0;
                else if (e.key === 'c' || e.key === 'C') document.getElementById('btn-clear-cars').click();
            });
        }

        function toggleRushHour() {
            STATE.isRushHour = !STATE.isRushHour;
            if (STATE.isRushHour) {
                ui.btnRushHour.classList.add('rush-hour-active');
                ui.badgeRushStatus.textContent = 'ĐANG BẬT 🔥';
                ui.badgeRushStatus.className = 'text-[10px] font-mono px-2 py-0.5 rounded bg-red-600 text-white font-extrabold uppercase animate-pulse';
            } else {
                ui.btnRushHour.classList.remove('rush-hour-active');
                ui.badgeRushStatus.textContent = 'TẮT';
                ui.badgeRushStatus.className = 'text-[10px] font-mono px-2 py-0.5 rounded bg-slate-800 text-slate-300 border border-white/10 uppercase font-bold';
            }
        }

        window.toggleRushHour = toggleRushHour;

        function renderUI() {
            ui.phaseName.textContent = PHASE_NAMES[STATE.phase];
            const sec = Math.ceil(Math.max(0, STATE.phaseTimeLeft));

            // NS status
            if (STATE.phase === 0) { // NS Straight Green
                ui.labelNS.textContent = 'ĐI THẲNG XANH';
                ui.labelNS.className = 'text-[11px] font-extrabold text-emerald-400 uppercase';
                ui.timerNS.textContent = sec;
                ui.subNSStraight.textContent = 'XANH';
                ui.subNSStraight.className = 'font-bold text-emerald-400 font-mono';
                ui.subNSLeft.textContent = 'ĐỎ';
                ui.subNSLeft.className = 'font-bold text-rose-400 font-mono';
                ui.cardNS.style.borderColor = 'rgba(16, 185, 129, 0.4)';
            } else if (STATE.phase === 1) { // NS Straight Yellow
                ui.labelNS.textContent = 'ĐÈN VÀNG';
                ui.labelNS.className = 'text-[11px] font-extrabold text-amber-400 uppercase';
                ui.timerNS.textContent = sec;
                ui.subNSStraight.textContent = 'VÀNG';
                ui.subNSStraight.className = 'font-bold text-amber-400 font-mono';
                ui.cardNS.style.borderColor = 'rgba(245, 158, 11, 0.4)';
            } else if (STATE.phase === 2) { // NS Left Turn Green
                ui.labelNS.textContent = 'RẼ TRÁI XANH';
                ui.labelNS.className = 'text-[11px] font-extrabold text-cyan-400 uppercase';
                ui.timerNS.textContent = sec;
                ui.subNSStraight.textContent = 'ĐỎ';
                ui.subNSStraight.className = 'font-bold text-rose-400 font-mono';
                ui.subNSLeft.textContent = 'XANH';
                ui.subNSLeft.className = 'font-bold text-cyan-400 font-mono';
                ui.cardNS.style.borderColor = 'rgba(6, 182, 212, 0.4)';
            } else { // NS Red
                ui.labelNS.textContent = 'DỪNG ĐÈN ĐỎ';
                ui.labelNS.className = 'text-[11px] font-extrabold text-rose-400 uppercase';
                ui.timerNS.textContent = sec;
                ui.subNSStraight.textContent = 'ĐỎ';
                ui.subNSStraight.className = 'font-bold text-rose-400 font-mono';
                ui.subNSLeft.textContent = 'ĐỎ';
                ui.subNSLeft.className = 'font-bold text-rose-400 font-mono';
                ui.cardNS.style.borderColor = 'rgba(239, 68, 68, 0.2)';
            }

            // EW status
            if (STATE.phase === 4) { // EW Straight Green
                ui.labelEW.textContent = 'ĐI THẲNG XANH';
                ui.labelEW.className = 'text-[11px] font-extrabold text-emerald-400 uppercase';
                ui.timerEW.textContent = sec;
                ui.subEWStraight.textContent = 'XANH';
                ui.subEWStraight.className = 'font-bold text-emerald-400 font-mono';
                ui.subEWLeft.textContent = 'ĐỎ';
                ui.subEWLeft.className = 'font-bold text-rose-400 font-mono';
                ui.cardEW.style.borderColor = 'rgba(16, 185, 129, 0.4)';
            } else if (STATE.phase === 5) { // EW Straight Yellow
                ui.labelEW.textContent = 'ĐÈN VÀNG';
                ui.labelEW.className = 'text-[11px] font-extrabold text-amber-400 uppercase';
                ui.timerEW.textContent = sec;
                ui.subEWStraight.textContent = 'VÀNG';
                ui.subEWStraight.className = 'font-bold text-amber-400 font-mono';
                ui.cardEW.style.borderColor = 'rgba(245, 158, 11, 0.4)';
            } else if (STATE.phase === 6) { // EW Left Turn Green
                ui.labelEW.textContent = 'RẼ TRÁI XANH';
                ui.labelEW.className = 'text-[11px] font-extrabold text-cyan-400 uppercase';
                ui.timerEW.textContent = sec;
                ui.subEWStraight.textContent = 'ĐỎ';
                ui.subEWStraight.className = 'font-bold text-rose-400 font-mono';
                ui.subEWLeft.textContent = 'XANH';
                ui.subEWLeft.className = 'font-bold text-cyan-400 font-mono';
                ui.cardEW.style.borderColor = 'rgba(6, 182, 212, 0.4)';
            } else { // EW Red
                ui.labelEW.textContent = 'DỪNG ĐÈN ĐỎ';
                ui.labelEW.className = 'text-[11px] font-extrabold text-rose-400 uppercase';
                ui.timerEW.textContent = sec;
                ui.subEWStraight.textContent = 'ĐỎ';
                ui.subEWStraight.className = 'font-bold text-rose-400 font-mono';
                ui.subEWLeft.textContent = 'ĐỎ';
                ui.subEWLeft.className = 'font-bold text-rose-400 font-mono';
                ui.cardEW.style.borderColor = 'rgba(239, 68, 68, 0.2)';
            }

            ui.statStraight.textContent = STATE.carsPassedStraight;
            ui.statTurns.textContent = STATE.carsPassedTurns;
            ui.statQueue.textContent = STATE.queuedCarsCount;

            const totalCarsOnMap = activeVehicles.length;
            const congestionIndex = totalCarsOnMap > 0 ? Math.min(100, Math.round((STATE.queuedCarsCount / totalCarsOnMap) * 100)) : 0;
            ui.statCongestion.textContent = `${congestionIndex}%`;
            if (congestionIndex > 50) {
                ui.statCongestion.className = 'font-mono text-base font-bold text-red-500 animate-pulse';
            } else if (congestionIndex > 25) {
                ui.statCongestion.className = 'font-mono text-base font-bold text-amber-400';
            } else {
                ui.statCongestion.className = 'font-mono text-base font-bold text-emerald-400';
            }
        }

        /* =========================================================================
           13. ANIMATION LOOP & DELTA TIMING
           ========================================================================= */
        let lastTime = performance.now();
        let frameCount = 0;
        let lastFpsUpdate = performance.now();

        initUI();

        function animate(currentTime) {
            requestAnimationFrame(animate);

            const rawDelta = (currentTime - lastTime) / 1000;
            lastTime = currentTime;
            const delta = Math.min(rawDelta, 0.1);

            frameCount++;
            if (currentTime - lastFpsUpdate >= 500) {
                const fps = Math.round((frameCount * 1000) / (currentTime - lastFpsUpdate));
                ui.fpsBadge.textContent = `${fps} FPS`;
                frameCount = 0;
                lastFpsUpdate = currentTime;
            }

            updateCameraTransition(delta);
            controls.update();

            if (!STATE.isPaused) {
                const simDelta = delta * STATE.simSpeed;

                updateTrafficLights(simDelta);
                spawnVehicles(simDelta);
                updateVehicles(simDelta);
            }

            renderUI();
            renderer.render(scene, camera);
        }

        requestAnimationFrame(animate);

        window.addEventListener('resize', () => {
            camera.aspect = window.innerWidth / window.innerHeight;
            camera.updateProjectionMatrix();
            renderer.setSize(window.innerWidth, window.innerHeight);
        });

    })();
    </script>
</body>
</html>
