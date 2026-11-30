<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Theo Dõi Calo, TDEE Động & Cân Nặng - Siêu Dự Án</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'sans-serif'],
                        mono: ['JetBrains Mono', 'monospace'],
                    },
                    colors: {
                        brand: {
                            50: '#fff7ed',
                            100: '#ffedd5',
                            500: '#f97316',
                            600: '#ea580c',
                            700: '#c2410c',
                        }
                    }
                }
            }
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>

    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .ring-progress { transition: stroke-dashoffset 0.6s cubic-bezier(0.22, 1, 0.36, 1); }
        .tab-panel { display: none; }
        .tab-panel.active { display: block; animation: fadeIn 0.2s ease-out; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(4px); } to { opacity: 1; transform: translateY(0); } }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
    <script>
        if (localStorage.getItem('fitness_theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>
</head>
<body class="bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100 min-h-screen pb-24 md:pb-10 transition-colors">

    <!-- Top Navbar -->
    <header class="sticky top-0 z-40 bg-white/85 dark:bg-slate-900/85 backdrop-blur-xl border-b border-slate-200 dark:border-slate-800">
        <div class="max-w-6xl mx-auto px-4 h-16 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <a href="{{ route('home') }}" class="w-9 h-9 rounded-xl bg-gradient-to-tr from-orange-500 to-amber-500 text-white flex items-center justify-center shadow-md shadow-orange-500/25 hover:scale-105 transition flex-shrink-0" title="Về trang chủ Siêu Dự Án">
                    <i class="fa-solid fa-fire-flame-curved"></i>
                </a>
                <div class="min-w-0">
                    <div class="font-extrabold text-sm sm:text-base tracking-tight truncate">Calo & TDEE Động</div>
                    <div class="text-[11px] text-slate-500 dark:text-slate-400 flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        <span id="header-today-label">Hôm nay: {{ $todayVn }}</span>
                    </div>
                </div>
            </div>

            <!-- Desktop Tabs -->
            <nav class="hidden md:flex items-center gap-1 bg-slate-100 dark:bg-slate-800/80 p-1 rounded-xl">
                <button data-tab="dashboard" class="nav-tab-btn px-3.5 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5">
                    <i class="fa-solid fa-gauge-high"></i> Hôm nay
                </button>
                <button data-tab="weight" class="nav-tab-btn px-3.5 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5">
                    <i class="fa-solid fa-chart-line"></i> Cân nặng
                </button>
                <button data-tab="history" class="nav-tab-btn px-3.5 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5">
                    <i class="fa-solid fa-calendar-days"></i> Lịch sử
                </button>
                <button data-tab="foods" class="nav-tab-btn px-3.5 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5">
                    <i class="fa-solid fa-utensils"></i> Thực phẩm
                </button>
                <button data-tab="settings" class="nav-tab-btn px-3.5 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5">
                    <i class="fa-solid fa-sliders"></i> Hồ sơ
                </button>
            </nav>

            <!-- Right Actions -->
            <div class="flex items-center gap-2">
                <button id="btn-toggle-theme" type="button" class="w-9 h-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-600 dark:text-amber-400 flex items-center justify-center hover:bg-slate-100 dark:hover:bg-slate-700 transition" title="Chuyển chế độ Sáng / Tối">
                    <i class="fa-solid fa-moon dark:hidden"></i>
                    <i class="fa-solid fa-sun hidden dark:inline"></i>
                </button>
                <div class="hidden sm:flex items-center gap-2 px-2.5 py-1.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-xs font-semibold">
                    <span class="w-6 h-6 rounded-full bg-orange-500 text-white flex items-center justify-center text-[11px] font-bold">
                        {{ strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}
                    </span>
                    <span class="max-w-[100px] truncate">{{ Auth::user()->name }}</span>
                </div>
                <a href="{{ route('home') }}" class="px-2.5 py-2 rounded-xl text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition" title="Trang chủ">
                    <i class="fa-solid fa-house"></i>
                </a>
            </div>
        </div>
    </header>

    <!-- Toast Container -->
    <div id="toast-container" class="fixed top-20 right-4 z-50 flex flex-col gap-2 max-w-sm w-[calc(100%-2rem)] pointer-events-none"></div>

    <!-- Main Content -->
    <main class="max-w-6xl mx-auto px-4 pt-5 space-y-6">

        <!-- =======================================================
             TAB 1: DASHBOARD HÔM NAY
             ======================================================= -->
        <section id="tab-dashboard" class="tab-panel active space-y-5">
            <!-- Low Calorie Warning Banner -->
            <div id="dash-low-kcal-warning" class="hidden rounded-2xl border border-amber-300 dark:border-amber-500/40 bg-amber-50 dark:bg-amber-950/40 px-4 py-3 text-sm text-amber-800 dark:text-amber-200 flex items-start gap-3">
                <i class="fa-solid fa-triangle-exclamation text-amber-500 mt-0.5"></i>
                <div id="dash-low-kcal-text"></div>
            </div>

            <!-- Realistic Goal Roadmap Pill -->
            <div id="dash-goal-roadmap" class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 px-4 py-3 shadow-sm flex flex-wrap items-center justify-between gap-2 text-xs">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-7 h-7 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center flex-shrink-0">
                        <i class="fa-solid fa-flag-checkered"></i>
                    </span>
                    <div class="min-w-0">
                        <span class="font-bold text-slate-800 dark:text-slate-100" id="dash-roadmap-main">Lộ trình mục tiêu: --</span>
                        <span class="text-slate-500 dark:text-slate-400 block sm:inline sm:ml-2" id="dash-roadmap-sub">--</span>
                    </div>
                </div>
                <button type="button" onclick="window.FitnessApp.goToTab('settings')" class="text-orange-600 dark:text-orange-400 font-bold hover:underline whitespace-nowrap">
                    Điều chỉnh tốc độ <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </button>
            </div>

            <!-- Hero Calorie Ring + KPI Cards -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                <!-- Left: Progress Ring & Macros -->
                <div class="lg:col-span-7 bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-5 sm:p-6 shadow-sm">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <h1 class="text-lg sm:text-xl font-extrabold tracking-tight">Tổng quan Hôm nay</h1>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Cân nặng tham chiếu: <strong id="dash-ref-weight" class="text-slate-800 dark:text-slate-200">--</strong> kg &bull;
                                BMR: <strong id="dash-bmr" class="text-slate-800 dark:text-slate-200">--</strong> kcal
                            </p>
                        </div>
                        <button type="button" onclick="window.FitnessApp.openAddMealModal('breakfast', window.FitnessApp.state.todayVn)" class="px-3.5 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-xs font-bold shadow-sm shadow-orange-500/30 transition flex items-center gap-1.5">
                            <i class="fa-solid fa-plus"></i> Thêm món
                        </button>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-5 items-center">
                        <!-- Circular Ring -->
                        <div class="sm:col-span-5 flex flex-col items-center justify-center">
                            <div class="relative w-44 h-44">
                                <svg class="w-full h-full -rotate-90" viewBox="0 0 160 160">
                                    <circle cx="80" cy="80" r="68" fill="none" stroke-width="12" class="stroke-slate-100 dark:stroke-slate-800"></circle>
                                    <circle id="dash-ring-circle" cx="80" cy="80" r="68" fill="none" stroke-width="12" stroke-linecap="round"
                                        stroke-dasharray="427.25" stroke-dashoffset="427.25"
                                        class="ring-progress stroke-orange-500"></circle>
                                </svg>
                                <div class="absolute inset-0 flex flex-col items-center justify-center text-center px-3">
                                    <span class="text-[11px] uppercase tracking-wider font-bold text-slate-400">Còn lại</span>
                                    <span id="dash-remaining" class="font-mono text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white">--</span>
                                    <span class="text-[11px] text-slate-500 dark:text-slate-400">kcal mục tiêu</span>
                                </div>
                            </div>
                        </div>

                        <!-- 4 Key Metrics -->
                        <div class="sm:col-span-7 grid grid-cols-2 gap-3">
                            <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/70 border border-slate-100 dark:border-slate-700/60">
                                <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">TDEE hôm nay</div>
                                <div id="dash-tdee" class="font-mono text-xl font-extrabold text-indigo-600 dark:text-indigo-400 mt-0.5">--</div>
                                <div class="text-[10px] text-slate-400 mt-0.5">BMR×1.2 + đi bộ + tập</div>
                            </div>
                            <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/70 border border-slate-100 dark:border-slate-700/60">
                                <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Đã nạp</div>
                                <div id="dash-intake" class="font-mono text-xl font-extrabold text-orange-600 dark:text-orange-400 mt-0.5">--</div>
                                <div class="text-[10px] text-slate-400 mt-0.5">Tổng kcal các bữa</div>
                            </div>
                            <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/70 border border-slate-100 dark:border-slate-700/60">
                                <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Mục tiêu nạp</div>
                                <div id="dash-target" class="font-mono text-xl font-extrabold text-slate-900 dark:text-white mt-0.5">--</div>
                                <div id="dash-deficit-goal-label" class="text-[10px] text-slate-400 mt-0.5">TDEE - 500 kcal</div>
                            </div>
                            <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/70 border border-slate-100 dark:border-slate-700/60">
                                <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Thực tế hôm nay</div>
                                <div id="dash-actual-deficit" class="font-mono text-xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-0.5">--</div>
                                <div id="dash-actual-deficit-sub" class="text-[10px] text-slate-400 mt-0.5">Thâm hụt / Thặng dư</div>
                            </div>
                        </div>
                    </div>

                    <!-- Macro Progress Bars -->
                    <div class="mt-6 pt-5 border-t border-slate-100 dark:border-slate-800 grid grid-cols-3 gap-4">
                        <div>
                            <div class="flex justify-between text-xs font-bold mb-1.5">
                                <span class="text-rose-600 dark:text-rose-400">Protein</span>
                                <span id="dash-macro-p-text" class="font-mono text-slate-600 dark:text-slate-300">0 / 0g</span>
                            </div>
                            <div class="h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                <div id="dash-macro-p-bar" class="h-full rounded-full bg-rose-500 transition-all duration-500" style="width:0%"></div>
                            </div>
                        </div>
                        <div>
                            <div class="flex justify-between text-xs font-bold mb-1.5">
                                <span class="text-sky-600 dark:text-sky-400">Carb</span>
                                <span id="dash-macro-c-text" class="font-mono text-slate-600 dark:text-slate-300">0 / 0g</span>
                            </div>
                            <div class="h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                <div id="dash-macro-c-bar" class="h-full rounded-full bg-sky-500 transition-all duration-500" style="width:0%"></div>
                            </div>
                        </div>
                        <div>
                            <div class="flex justify-between text-xs font-bold mb-1.5">
                                <span class="text-amber-600 dark:text-amber-400">Fat</span>
                                <span id="dash-macro-f-text" class="font-mono text-slate-600 dark:text-slate-300">0 / 0g</span>
                            </div>
                            <div class="h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                <div id="dash-macro-f-bar" class="h-full rounded-full bg-amber-500 transition-all duration-500" style="width:0%"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right: Dynamic Activity (Steps & Workouts) -->
                <div class="lg:col-span-5 bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-5 sm:p-6 shadow-sm flex flex-col justify-between gap-4">
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <h2 class="text-base font-extrabold flex items-center gap-2">
                                <i class="fa-solid fa-person-running text-indigo-500"></i> Vận động Hôm nay
                            </h2>
                            <span class="text-[11px] font-mono px-2 py-0.5 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-300 font-bold" id="dash-activity-bonus">+0 kcal</span>
                        </div>

                        <!-- Steps Input -->
                        <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/70 border border-slate-100 dark:border-slate-700/60 mb-4">
                            <div class="flex items-center justify-between mb-2">
                                <label for="dash-steps-input" class="text-xs font-bold text-slate-700 dark:text-slate-300 flex items-center gap-1.5">
                                    <i class="fa-solid fa-shoe-prints text-emerald-500"></i> Số bước đi bộ
                                </label>
                                <span class="text-[11px] text-emerald-600 dark:text-emerald-400 font-semibold" id="dash-walking-kcal">+0 kcal</span>
                            </div>
                            <div class="flex gap-2">
                                <input id="dash-steps-input" type="number" min="0" max="150000" step="100" value="0"
                                    class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm font-mono font-bold focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                <button id="btn-save-steps" type="button" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold whitespace-nowrap transition">
                                    Cập nhật
                                </button>
                            </div>
                            <p class="text-[10px] text-slate-400 mt-1.5">Tính phần bước vượt mức nền 2.000 bước (0.00055 × kg/bước).</p>
                        </div>

                        <!-- Workouts List -->
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-bold text-slate-700 dark:text-slate-300">Bài tập trong ngày</span>
                            <button type="button" onclick="window.FitnessApp.openWorkoutModal(window.FitnessApp.state.todayVn)" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline flex items-center gap-1">
                                <i class="fa-solid fa-plus-circle"></i> Thêm bài tập
                            </button>
                        </div>
                        <div id="dash-workouts-list" class="space-y-2 max-h-44 overflow-y-auto pr-1"></div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                        <span>Nền thụ động (BMR×1.2)</span>
                        <span id="dash-sedentary-kcal" class="font-mono font-bold text-slate-700 dark:text-slate-300">-- kcal</span>
                    </div>
                </div>
            </div>

            <!-- Meals Section (Sáng / Trưa / Tối / Phụ) -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4" id="dash-meals-container"></div>
        </section>

        <!-- =======================================================
             TAB 2: CÂN NẶNG & BIỂU ĐỒ SO SÁNH
             ======================================================= -->
        <section id="tab-weight" class="tab-panel space-y-5">
            <!-- Quick Log Form -->
            <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-5 shadow-sm">
                <h2 class="text-base font-extrabold mb-3 flex items-center gap-2">
                    <i class="fa-solid fa-weight-scale text-orange-500"></i> Ghi nhận Cân nặng
                </h2>
                <form id="form-weight-log" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                    <div class="sm:col-span-3">
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Ngày cân</label>
                        <input id="weight-date-input" type="date" required value="{{ $todayVn }}"
                            class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                    </div>
                    <div class="sm:col-span-3">
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Cân nặng (kg)</label>
                        <input id="weight-kg-input" type="number" step="0.1" min="20" max="300" required placeholder="VD: 70.5"
                            class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-mono font-bold">
                    </div>
                    <div class="sm:col-span-4">
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Ghi chú (tùy chọn)</label>
                        <input id="weight-note-input" type="text" maxlength="255" placeholder="VD: Cân sáng sau ngủ dậy"
                            class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-sm font-bold shadow-sm transition">
                            Lưu cân
                        </button>
                    </div>
                </form>
            </div>

            <!-- 4 Variance Summary Cards -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                    <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">Cân nặng hiện tại</div>
                    <div id="w-sum-actual" class="font-mono text-2xl font-extrabold mt-1">-- kg</div>
                    <div id="w-sum-actual-date" class="text-[11px] text-slate-400 mt-1">--</div>
                </div>
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                    <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">Cân nặng lý thuyết</div>
                    <div id="w-sum-theory" class="font-mono text-2xl font-extrabold text-indigo-600 dark:text-indigo-400 mt-1">-- kg</div>
                    <div class="text-[11px] text-slate-400 mt-1">Theo tích lũy 7.700 kcal/kg</div>
                </div>
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                    <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">Độ lệch (Thực tế - Lý thuyết)</div>
                    <div id="w-sum-variance" class="font-mono text-2xl font-extrabold mt-1">-- kg</div>
                    <div id="w-sum-hint" class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 leading-snug">--</div>
                </div>
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                    <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">Tổng số kg đã giảm</div>
                    <div id="w-sum-lost" class="font-mono text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1">-- kg</div>
                    <div id="w-sum-target-rem" class="text-[11px] text-slate-400 mt-1">Mục tiêu: -- kg</div>
                    <div id="w-sum-eta" class="text-[11px] font-semibold text-indigo-600 dark:text-indigo-400 mt-0.5">Dự kiến: --</div>
                </div>
            </div>

            <!-- Dual-Line Comparison Chart -->
            <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-5 shadow-sm">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                    <div>
                        <h3 class="text-base font-extrabold">Biểu đồ So sánh: Thực tế vs. Lý thuyết</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Nét liền: Cân nặng thực tế &bull; Nét đứt: Cân nặng lý thuyết &bull; Đường ngang: Mục tiêu</p>
                    </div>
                    <div class="flex items-center gap-1 bg-slate-100 dark:bg-slate-800 p-1 rounded-xl self-start">
                        <button data-range="7" class="weight-range-btn px-3 py-1 rounded-lg text-xs font-bold">7 ngày</button>
                        <button data-range="14" class="weight-range-btn px-3 py-1 rounded-lg text-xs font-bold">14 ngày</button>
                        <button data-range="30" class="weight-range-btn px-3 py-1 rounded-lg text-xs font-bold">30 ngày</button>
                        <button data-range="all" class="weight-range-btn px-3 py-1 rounded-lg text-xs font-bold">Tất cả</button>
                    </div>
                </div>
                <div class="relative h-72 sm:h-80 w-full">
                    <canvas id="weight-comparison-chart"></canvas>
                </div>
            </div>

            <!-- Weight History Table -->
            <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-5 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-base font-extrabold">Lịch sử Cân nặng theo thời gian</h3>
                    <span id="w-history-count" class="text-xs text-slate-400 font-semibold">0 bản ghi</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 dark:border-slate-800 text-xs uppercase text-slate-500 dark:text-slate-400">
                                <th class="py-2.5 px-3">Ngày</th>
                                <th class="py-2.5 px-3">Thực tế</th>
                                <th class="py-2.5 px-3">Thay đổi</th>
                                <th class="py-2.5 px-3">Lý thuyết</th>
                                <th class="py-2.5 px-3">Chênh lệch</th>
                                <th class="py-2.5 px-3">Ghi chú</th>
                                <th class="py-2.5 px-3 text-right">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody id="weight-history-tbody" class="divide-y divide-slate-100 dark:divide-slate-800/70"></tbody>
                    </table>
                </div>
                <div id="weight-history-pagination" class="mt-4 flex items-center justify-between text-xs"></div>
            </div>
        </section>

        <!-- =======================================================
             TAB 3: LỊCH SỬ ĂN UỐNG & CHỈNH SỬA NGÀY QUÁ KHỨ
             ======================================================= -->
        <section id="tab-history" class="tab-panel space-y-5">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                <!-- Left: Month Calendar -->
                <div class="lg:col-span-5 bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-5 shadow-sm">
                    <div class="flex items-center justify-between mb-4">
                        <button id="cal-prev-month" type="button" class="w-8 h-8 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 flex items-center justify-center transition">
                            <i class="fa-solid fa-chevron-left text-xs"></i>
                        </button>
                        <h2 id="cal-month-title" class="text-sm font-extrabold uppercase tracking-wider">--</h2>
                        <button id="cal-next-month" type="button" class="w-8 h-8 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 flex items-center justify-center transition">
                            <i class="fa-solid fa-chevron-right text-xs"></i>
                        </button>
                    </div>

                    <div class="grid grid-cols-7 gap-1 text-center text-[11px] font-bold text-slate-400 mb-2">
                        <div>T2</div><div>T3</div><div>T4</div><div>T5</div><div>T6</div><div>T7</div><div>CN</div>
                    </div>
                    <div id="cal-grid" class="grid grid-cols-7 gap-1.5"></div>

                    <div class="mt-4 pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-wrap gap-3 text-[11px] text-slate-500 dark:text-slate-400">
                        <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> Đạt thâm hụt</span>
                        <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-amber-400"></span> Sát TDEE</span>
                        <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span> Vượt TDEE</span>
                    </div>
                </div>

                <!-- Right: Past Day Inspector & Editor -->
                <div class="lg:col-span-7 bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-5 shadow-sm space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100 dark:border-slate-800">
                        <div>
                            <h3 class="text-base font-extrabold">Chi tiết ngày <span id="hist-selected-date" class="text-orange-500 font-mono">--</span></h3>
                            <p id="hist-meta-line" class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">--</p>
                        </div>
                        <div class="flex gap-2">
                            <button type="button" onclick="window.FitnessApp.openWorkoutModal(window.FitnessApp.state.historyDate)" class="px-3 py-1.5 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-300 text-xs font-bold hover:bg-indigo-100 transition">
                                + Bài tập
                            </button>
                            <button type="button" onclick="window.FitnessApp.openAddMealModal('lunch', window.FitnessApp.state.historyDate)" class="px-3 py-1.5 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-xs font-bold transition">
                                + Thêm món
                            </button>
                        </div>
                    </div>

                    <!-- Past day summary bar -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-center">
                        <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/70">
                            <div class="text-[10px] text-slate-400 font-bold uppercase">TDEE</div>
                            <div id="hist-tdee" class="font-mono font-extrabold text-indigo-600 dark:text-indigo-400">--</div>
                        </div>
                        <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/70">
                            <div class="text-[10px] text-slate-400 font-bold uppercase">Đã nạp</div>
                            <div id="hist-intake" class="font-mono font-extrabold text-orange-600 dark:text-orange-400">--</div>
                        </div>
                        <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/70">
                            <div class="text-[10px] text-slate-400 font-bold uppercase">Thâm hụt</div>
                            <div id="hist-deficit" class="font-mono font-extrabold text-emerald-600 dark:text-emerald-400">--</div>
                        </div>
                        <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/70">
                            <div class="text-[10px] text-slate-400 font-bold uppercase">Macros (P/C/F)</div>
                            <div id="hist-macros" class="font-mono text-xs font-bold mt-1">--</div>
                        </div>
                    </div>

                    <!-- Edit Steps for Past Day -->
                    <div class="flex items-center gap-2 p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/60">
                        <span class="text-xs font-bold text-slate-600 dark:text-slate-300 whitespace-nowrap"><i class="fa-solid fa-shoe-prints text-emerald-500 mr-1"></i>Bước đi:</span>
                        <input id="hist-steps-input" type="number" min="0" max="150000" step="100" class="w-28 px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-mono font-bold">
                        <button id="btn-hist-save-steps" type="button" class="px-3 py-1.5 rounded-lg bg-indigo-600 text-white text-xs font-bold hover:bg-indigo-700 transition">Lưu bước</button>
                        <span id="hist-walking-kcal" class="text-[11px] text-emerald-600 dark:text-emerald-400 font-semibold ml-auto">+0 kcal</span>
                    </div>

                    <!-- Past Day Workouts -->
                    <div id="hist-workouts-list" class="space-y-1.5"></div>

                    <!-- Past Day Meals -->
                    <div id="hist-meals-list" class="space-y-3"></div>
                </div>
            </div>
        </section>

        <!-- =======================================================
             TAB 4: THƯ VIỆN THỰC PHẨM
             ======================================================= -->
        <section id="tab-foods" class="tab-panel space-y-5">
            <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-5 shadow-sm">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                    <div>
                        <h2 class="text-base font-extrabold">Thư viện Thực phẩm (trên 100g)</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Hỗ trợ tìm kiếm không dấu tiếng Việt (VD: "uc ga", "dau phu", "com trang").</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto">
                        <button type="button" onclick="window.FitnessApp.openFoodImportModal()" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition flex items-center gap-1.5">
                            <i class="fa-solid fa-file-import"></i> Nhập Excel / SQL
                        </button>
                        <button type="button" onclick="window.FitnessApp.openFoodEditorModal()" class="px-4 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-xs font-bold shadow-sm transition">
                            <i class="fa-solid fa-plus mr-1"></i> Thêm thực phẩm cá nhân
                        </button>
                    </div>
                </div>

                <!-- Filters -->
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 mb-4">
                    <div class="sm:col-span-6 relative">
                        <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                        <input id="lib-search-input" type="text" placeholder="Tìm thực phẩm (gõ không dấu vẫn ra)..."
                            class="w-full pl-9 pr-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500">
                    </div>
                    <div class="sm:col-span-3">
                        <select id="lib-category-filter" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                            <option value="all">Tất cả danh mục</option>
                            @foreach($foodCategories as $cat)
                                <option value="{{ $cat }}">{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-3 flex items-center">
                        <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 dark:text-slate-300 cursor-pointer select-none">
                            <input id="lib-only-custom" type="checkbox" class="rounded text-orange-500 focus:ring-orange-500 w-4 h-4">
                            Chỉ thực phẩm tôi tạo
                        </label>
                    </div>
                </div>

                <div id="lib-foods-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3"></div>
            </div>
        </section>

        <!-- =======================================================
             TAB 5: CÀI ĐẶT HỒ SƠ & TIỆN ÍCH KIỂM THỬ
             ======================================================= -->
        <section id="tab-settings" class="tab-panel space-y-5">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                <div class="lg:col-span-8 bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-5 sm:p-6 shadow-sm">
                    <h2 class="text-base font-extrabold mb-4 flex items-center gap-2">
                        <i class="fa-solid fa-user-gear text-orange-500"></i> Hồ sơ Thể chất & Mục tiêu
                    </h2>
                    <form id="form-profile-settings" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Giới tính</label>
                            <select id="prof-gender" name="gender" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                                <option value="male">Nam</option>
                                <option value="female">Nữ</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Tuổi</label>
                            <input id="prof-age" name="age" type="number" min="12" max="100" required class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-mono font-bold">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Chiều cao (cm)</label>
                            <input id="prof-height" name="height_cm" type="number" step="0.5" min="120" max="230" required class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-mono font-bold">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Ngày bắt đầu lộ trình</label>
                            <input id="prof-start-date" name="start_date" type="date" required class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Cân nặng bắt đầu (kg)</label>
                            <input id="prof-start-weight" name="start_weight_kg" type="number" step="0.1" min="30" max="250" required class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-mono font-bold">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Cân nặng mục tiêu (kg)</label>
                            <input id="prof-target-weight" name="target_weight_kg" type="number" step="0.1" min="30" max="250" required class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-mono font-bold">
                        </div>

                        <!-- Bộ điều khiển tốc độ giảm/tăng cân theo tuần (thực tế hóa theo thể trạng) -->
                        <div class="sm:col-span-2 p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700/70 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <label for="prof-weekly-goal" class="text-xs font-extrabold text-slate-800 dark:text-slate-100 flex items-center gap-1.5">
                                        <i class="fa-solid fa-gauge text-orange-500"></i>
                                        <span id="prof-goal-type-label">Tốc độ giảm cân mỗi tuần (kg/tuần)</span>
                                    </label>
                                    <p id="prof-limits-hint" class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                                        Mức tối ưu: ≤ 0.7 kg/tuần &bull; Trần an toàn cho thể trạng: 0.9 kg/tuần
                                    </p>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <input id="prof-weekly-goal" name="weekly_goal_kg" type="number" step="0.05" min="0" max="1.25" value="0.50" required
                                        class="w-20 px-2.5 py-1.5 rounded-xl border border-orange-300 dark:border-orange-500/50 bg-white dark:bg-slate-900 font-mono font-extrabold text-sm text-center text-orange-600 dark:text-orange-400">
                                    <span class="text-xs font-bold text-slate-500">kg/tuần</span>
                                </div>
                            </div>

                            <input id="prof-weekly-slider" type="range" min="0.10" max="1.00" step="0.05" value="0.50"
                                class="w-full accent-orange-500 cursor-pointer">

                            <!-- Các mốc chọn nhanh thực tế (tự động khóa mức vượt trần thể trạng) -->
                            <div class="flex flex-wrap gap-1.5" id="prof-weekly-presets">
                                <button type="button" data-weekly="0.25" class="weekly-preset-btn px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-[11px] font-bold transition">0.25 kg (Nhẹ nhàng)</button>
                                <button type="button" data-weekly="0.50" class="weekly-preset-btn px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-[11px] font-bold transition">0.50 kg (Bền vững)</button>
                                <button type="button" data-weekly="0.75" class="weekly-preset-btn px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-[11px] font-bold transition">0.75 kg (Tích cực)</button>
                                <button type="button" data-weekly="1.00" class="weekly-preset-btn px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-[11px] font-bold transition">1.00 kg (Tối đa)</button>
                            </div>

                            <!-- Bảng Dự báo Lộ trình Tự động -->
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-2 border-t border-slate-200/70 dark:border-slate-700/70 text-center">
                                <div class="p-2 rounded-xl bg-white dark:bg-slate-900/80">
                                    <div class="text-[10px] font-bold text-slate-400 uppercase">Số ngày dự kiến</div>
                                    <div id="prof-est-days" class="font-mono text-base font-extrabold text-indigo-600 dark:text-indigo-400 mt-0.5">-- ngày</div>
                                </div>
                                <div class="p-2 rounded-xl bg-white dark:bg-slate-900/80">
                                    <div class="text-[10px] font-bold text-slate-400 uppercase">Ngày đạt mục tiêu</div>
                                    <div id="prof-est-date" class="font-mono text-xs font-extrabold text-slate-800 dark:text-slate-100 mt-1">--</div>
                                </div>
                                <div class="p-2 rounded-xl bg-white dark:bg-slate-900/80">
                                    <div class="text-[10px] font-bold text-slate-400 uppercase">Chênh lệch / ngày</div>
                                    <div id="prof-est-deficit" class="font-mono text-sm font-extrabold text-orange-600 dark:text-orange-400 mt-0.5">-- kcal</div>
                                </div>
                                <div class="p-2 rounded-xl bg-white dark:bg-slate-900/80">
                                    <div class="text-[10px] font-bold text-slate-400 uppercase">BMI Hiện tại → Mục tiêu</div>
                                    <div id="prof-est-bmi" class="font-mono text-xs font-extrabold text-emerald-600 dark:text-emerald-400 mt-1">-- → --</div>
                                </div>
                            </div>

                            <!-- Khung cảnh báo thực tế theo thể trạng -->
                            <div id="prof-realism-alert" class="rounded-xl p-3 text-xs leading-relaxed"></div>
                        </div>

                        <div class="sm:col-span-2 pt-1">
                            <button id="btn-save-profile" type="submit" class="px-6 py-2.5 rounded-xl bg-orange-500 hover:bg-orange-600 disabled:opacity-50 disabled:cursor-not-allowed text-white text-sm font-bold shadow-sm transition">
                                <i class="fa-solid fa-floppy-disk mr-1.5"></i> Lưu thay đổi hồ sơ
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Testing Utilities -->
                <div class="lg:col-span-4 space-y-4">
                    <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-5 shadow-sm space-y-3">
                        <h3 class="text-sm font-extrabold flex items-center gap-2">
                            <i class="fa-solid fa-flask text-indigo-500"></i> Tiện ích Kiểm thử (Tài khoản của bạn)
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                            Tạo nhanh 14 ngày dữ liệu giả lập (bữa ăn, số bước, tập luyện, cân nặng) để kiểm tra ngay biểu đồ so sánh Thực tế vs. Lý thuyết và lịch ăn uống.
                        </p>
                        <button id="btn-seed-demo" type="button" class="w-full py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition flex items-center justify-center gap-2">
                            <i class="fa-solid fa-wand-magic-sparkles"></i> Tạo dữ liệu mẫu 14 ngày
                        </button>
                        <button id="btn-clear-data" type="button" class="w-full py-2.5 px-4 rounded-xl border border-rose-200 dark:border-rose-500/40 text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 text-xs font-bold transition flex items-center justify-center gap-2">
                            <i class="fa-solid fa-trash-can"></i> Xóa sạch dữ liệu tracking của tôi
                        </button>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Mobile Bottom Navigation -->
    <nav class="md:hidden fixed bottom-0 left-0 right-0 z-40 bg-white/95 dark:bg-slate-900/95 backdrop-blur-xl border-t border-slate-200 dark:border-slate-800 px-2 py-1.5 grid grid-cols-5 gap-1">
        <button data-tab="dashboard" class="nav-tab-mobile flex flex-col items-center py-1 rounded-xl text-[10px] font-bold">
            <i class="fa-solid fa-gauge-high text-base mb-0.5"></i> Hôm nay
        </button>
        <button data-tab="weight" class="nav-tab-mobile flex flex-col items-center py-1 rounded-xl text-[10px] font-bold">
            <i class="fa-solid fa-chart-line text-base mb-0.5"></i> Cân nặng
        </button>
        <button data-tab="history" class="nav-tab-mobile flex flex-col items-center py-1 rounded-xl text-[10px] font-bold">
            <i class="fa-solid fa-calendar-days text-base mb-0.5"></i> Lịch sử
        </button>
        <button data-tab="foods" class="nav-tab-mobile flex flex-col items-center py-1 rounded-xl text-[10px] font-bold">
            <i class="fa-solid fa-utensils text-base mb-0.5"></i> Thực phẩm
        </button>
        <button data-tab="settings" class="nav-tab-mobile flex flex-col items-center py-1 rounded-xl text-[10px] font-bold">
            <i class="fa-solid fa-sliders text-base mb-0.5"></i> Hồ sơ
        </button>
    </nav>

    <!-- =======================================================
         MODAL 1: THÊM MÓN ĂN (3 CHẾ ĐỘ)
         ======================================================= -->
    <div id="modal-add-meal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4">
        <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 max-w-xl w-full max-h-[90vh] flex flex-col shadow-2xl overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-extrabold">Thêm món ăn vào nhật ký</h3>
                    <p id="meal-modal-subtitle" class="text-xs text-slate-500 dark:text-slate-400">Ngày --</p>
                </div>
                <button type="button" onclick="window.FitnessApp.closeModal('modal-add-meal')" class="w-8 h-8 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center justify-center">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="p-5 overflow-y-auto space-y-4">
                <!-- Chọn bữa -->
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1.5">Bữa ăn</label>
                    <div class="grid grid-cols-4 gap-2" id="meal-type-selector">
                        @foreach($mealTypes as $key => $label)
                            <button type="button" data-meal-type="{{ $key }}" class="meal-type-pill py-2 rounded-xl border text-xs font-bold transition">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>

                <!-- 3 Mode Tabs -->
                <div class="grid grid-cols-3 gap-1 bg-slate-100 dark:bg-slate-800 p-1 rounded-xl">
                    <button type="button" data-meal-mode="library" class="meal-mode-btn py-2 rounded-lg text-xs font-bold transition">Từ Thư viện</button>
                    <button type="button" data-meal-mode="create_reusable" class="meal-mode-btn py-2 rounded-lg text-xs font-bold transition">Lưu món mới</button>
                    <button type="button" data-meal-mode="one_time" class="meal-mode-btn py-2 rounded-lg text-xs font-bold transition">Ăn 1 lần</button>
                </div>

                <!-- MODE 1: LIBRARY -->
                <div id="meal-mode-library" class="space-y-3">
                    <div class="relative">
                        <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                        <input id="modal-food-search" type="text" placeholder="Tìm món (VD: uc ga, com trang, dau phu)..."
                            class="w-full pl-9 pr-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500">
                    </div>
                    <div id="modal-food-results" class="max-h-48 overflow-y-auto space-y-1.5 pr-1"></div>

                    <!-- Selected food gram calculator -->
                    <div id="modal-selected-food-box" class="hidden p-4 rounded-2xl bg-orange-50 dark:bg-orange-950/30 border border-orange-200 dark:border-orange-500/30 space-y-3">
                        <div class="flex items-center justify-between">
                            <div>
                                <div id="sel-food-name" class="text-sm font-extrabold text-slate-900 dark:text-white">--</div>
                                <div id="sel-food-per100" class="text-[11px] text-slate-500 dark:text-slate-400">--</div>
                            </div>
                            <button type="button" id="btn-clear-sel-food" class="text-xs text-slate-400 hover:text-rose-500"><i class="fa-solid fa-xmark"></i></button>
                        </div>
                        <div class="flex items-center gap-2">
                            <input id="sel-food-grams" type="number" min="1" max="5000" step="5" value="100"
                                class="w-28 px-3 py-2 rounded-xl border border-orange-300 dark:border-orange-500/50 bg-white dark:bg-slate-900 font-mono font-bold text-sm">
                            <span class="text-xs font-bold text-slate-600 dark:text-slate-300">gram</span>
                            <div class="flex gap-1 ml-auto">
                                <button type="button" data-preset-g="50" class="preset-g-btn px-2 py-1 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-[11px] font-bold">50g</button>
                                <button type="button" data-preset-g="100" class="preset-g-btn px-2 py-1 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-[11px] font-bold">100g</button>
                                <button type="button" data-preset-g="150" class="preset-g-btn px-2 py-1 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-[11px] font-bold">150g</button>
                                <button type="button" data-preset-g="200" class="preset-g-btn px-2 py-1 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-[11px] font-bold">200g</button>
                            </div>
                        </div>
                        <div class="grid grid-cols-4 gap-2 text-center bg-white dark:bg-slate-900/80 p-2.5 rounded-xl text-xs">
                            <div><div class="text-[10px] text-slate-400">Kcal</div><div id="prev-kcal" class="font-mono font-extrabold text-orange-600">0</div></div>
                            <div><div class="text-[10px] text-slate-400">Protein</div><div id="prev-p" class="font-mono font-bold text-rose-500">0g</div></div>
                            <div><div class="text-[10px] text-slate-400">Carb</div><div id="prev-c" class="font-mono font-bold text-sky-500">0g</div></div>
                            <div><div class="text-[10px] text-slate-400">Fat</div><div id="prev-f" class="font-mono font-bold text-amber-500">0g</div></div>
                        </div>
                        <button id="btn-submit-library-meal" type="button" class="w-full py-2.5 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-sm font-bold transition">
                            Xác nhận thêm vào bữa
                        </button>
                    </div>
                </div>

                <!-- MODE 2: CREATE REUSABLE -->
                <form id="form-meal-reusable" class="hidden space-y-3">
                    <p class="text-xs text-slate-500 dark:text-slate-400 bg-slate-50 dark:bg-slate-800/70 p-2.5 rounded-xl">
                        <i class="fa-solid fa-bookmark text-indigo-500 mr-1"></i> Món này sẽ được <strong>lưu vào Thư viện cá nhân</strong> để tái sử dụng cho các lần sau và thêm ngay vào bữa ăn hiện tại.
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold mb-1">Tên thực phẩm *</label>
                            <input name="name" type="text" required placeholder="VD: Bánh mì đen nguyên cám" class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold mb-1">Danh mục *</label>
                            <select name="category" class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm">
                                @foreach($foodCategories as $cat)
                                    <option value="{{ $cat }}">{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        <div>
                            <label class="block text-[11px] font-bold mb-1">Kcal / 100g *</label>
                            <input name="kcal_per_100g" type="number" step="0.1" min="0" required class="w-full px-2.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-mono font-bold">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold mb-1">Protein (g)</label>
                            <input name="protein_per_100g" type="number" step="0.1" min="0" value="0" class="w-full px-2.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-mono">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold mb-1">Carb (g)</label>
                            <input name="carb_per_100g" type="number" step="0.1" min="0" value="0" class="w-full px-2.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-mono">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold mb-1">Fat (g)</label>
                            <input name="fat_per_100g" type="number" step="0.1" min="0" value="0" class="w-full px-2.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-mono">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Khối lượng ăn lần này (gram) *</label>
                        <input name="grams" type="number" min="1" max="5000" value="100" required class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-mono font-bold">
                    </div>
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-sm font-bold transition">
                        Lưu vào Thư viện & Thêm vào bữa
                    </button>
                </form>

                <!-- MODE 3: ONE-TIME ENTRY -->
                <form id="form-meal-onetime" class="hidden space-y-3">
                    <p class="text-xs text-slate-500 dark:text-slate-400 bg-amber-50 dark:bg-amber-950/30 p-2.5 rounded-xl border border-amber-200/60 dark:border-amber-500/30">
                        <i class="fa-solid fa-bolt text-amber-500 mr-1"></i> <strong>Chỉ dùng 1 lần cho bữa này:</strong> Không lưu vào thư viện thực phẩm. Phù hợp khi ăn ngoài quán, ăn tiệc.
                    </p>
                    <div>
                        <label class="block text-xs font-bold mb-1">Tên món ăn *</label>
                        <input name="food_name" type="text" required placeholder="VD: Bún bò ngoài quán, Tiệc tất niên..." class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm">
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        <div>
                            <label class="block text-[11px] font-bold mb-1">Tổng Kcal *</label>
                            <input name="kcal" type="number" step="1" min="0" required placeholder="550" class="w-full px-2.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-mono font-bold">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold mb-1">Protein (g)</label>
                            <input name="protein" type="number" step="0.5" min="0" placeholder="0" class="w-full px-2.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-mono">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold mb-1">Carb (g)</label>
                            <input name="carb" type="number" step="0.5" min="0" placeholder="0" class="w-full px-2.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-mono">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold mb-1">Fat (g)</label>
                            <input name="fat" type="number" step="0.5" min="0" placeholder="0" class="w-full px-2.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-mono">
                        </div>
                    </div>
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-sm font-bold transition">
                        Thêm nhanh vào bữa ăn
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- =======================================================
         MODAL 2: THÊM BÀI TẬP (MET HOẶC NHẬP TAY KCAL)
         ======================================================= -->
    <div id="modal-add-workout" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4">
        <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 max-w-lg w-full shadow-2xl overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-extrabold">Thêm bài tập trong ngày</h3>
                    <p id="workout-modal-subtitle" class="text-xs text-slate-500 dark:text-slate-400">Ngày --</p>
                </div>
                <button type="button" onclick="window.FitnessApp.closeModal('modal-add-workout')" class="w-8 h-8 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center justify-center">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <form id="form-add-workout" class="p-5 space-y-4">
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-2">Chọn nhanh bài tập (tự tính theo MET)</label>
                    <div class="flex flex-wrap gap-1.5" id="workout-presets-box">
                        @foreach($workoutPresets as $preset)
                            <button type="button" data-w-name="{{ $preset['name'] }}" data-w-met="{{ $preset['met'] }}"
                                class="workout-preset-btn px-2.5 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-semibold hover:border-indigo-500 hover:text-indigo-600 dark:hover:text-indigo-400 transition">
                                {{ $preset['name'] }} <span class="text-[10px] opacity-60">({{ $preset['met'] }})</span>
                            </button>
                        @endforeach
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold mb-1">Tên bài tập *</label>
                        <input id="w-name-input" name="name" type="text" required placeholder="VD: Gym / Chạy bộ" class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Thời lượng (phút) *</label>
                        <input id="w-duration-input" name="duration_min" type="number" min="1" max="600" value="45" required class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-mono font-bold">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold mb-1">Hệ số MET (tự động)</label>
                        <input id="w-met-input" name="met_value" type="number" step="0.1" min="1" max="25" placeholder="VD: 5.5" class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Hoặc nhập tay Kcal đốt</label>
                        <input id="w-kcal-input" name="kcal_burned" type="number" step="1" min="1" max="5000" placeholder="Để trống nếu dùng MET" class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-mono font-bold">
                    </div>
                </div>
                <div class="p-3 rounded-xl bg-indigo-50 dark:bg-indigo-950/40 text-xs text-indigo-700 dark:text-indigo-300 flex items-center justify-between">
                    <span>Ước tính đốt cháy:</span>
                    <strong id="w-kcal-preview" class="font-mono text-sm">0 kcal</strong>
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold transition">
                    Lưu bài tập & Cập nhật TDEE
                </button>
            </form>
        </div>
    </div>

    <!-- =======================================================
         MODAL 3: THÊM / SỬA THỰC PHẨM TRONG THƯ VIỆN
         ======================================================= -->
    <div id="modal-food-editor" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4">
        <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 max-w-md w-full shadow-2xl overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                <h3 id="food-editor-title" class="text-base font-extrabold">Thêm thực phẩm cá nhân</h3>
                <button type="button" onclick="window.FitnessApp.closeModal('modal-food-editor')" class="w-8 h-8 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center justify-center">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <form id="form-food-editor" class="p-5 space-y-3">
                <input type="hidden" id="fe-id" value="">
                <div>
                    <label class="block text-xs font-bold mb-1">Tên thực phẩm *</label>
                    <input id="fe-name" type="text" required class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Danh mục *</label>
                    <select id="fe-category" class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm">
                        @foreach($foodCategories as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold mb-1">Kcal / 100g *</label>
                        <input id="fe-kcal" type="number" step="0.1" min="0" required class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-mono font-bold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Protein / 100g</label>
                        <input id="fe-p" type="number" step="0.1" min="0" value="0" class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Carb / 100g</label>
                        <input id="fe-c" type="number" step="0.1" min="0" value="0" class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Fat / 100g</label>
                        <input id="fe-f" type="number" step="0.1" min="0" value="0" class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-mono">
                    </div>
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-sm font-bold transition mt-2">
                    Lưu thực phẩm
                </button>
            </form>
        </div>
    </div>

    <!-- =======================================================
         MODAL 4: NHẬP HÀNG LOẠT THỰC PHẨM BẰNG EXCEL / CSV / SQL
         ======================================================= -->
    <div id="modal-food-import" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4">
        <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 max-w-xl w-full max-h-[90vh] flex flex-col shadow-2xl overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-extrabold flex items-center gap-2">
                        <i class="fa-solid fa-file-import text-emerald-500"></i> Nhập thực phẩm bằng Excel / SQL
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Thêm hàng loạt món vào Thư viện cá nhân (tối đa 500 món/lần).</p>
                </div>
                <button type="button" onclick="window.FitnessApp.closeModal('modal-food-import')" class="w-8 h-8 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center justify-center">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="p-5 overflow-y-auto space-y-4">
                <!-- Khu vực tải file mẫu -->
                <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700/70 space-y-2.5">
                    <div class="text-xs font-extrabold text-slate-700 dark:text-slate-200 flex items-center gap-1.5">
                        <i class="fa-solid fa-download text-orange-500"></i> Tải file mẫu chuẩn (gồm sẵn 5 món ví dụ):
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('fitness.api.foods.template', ['format' => 'xlsx']) }}" class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition inline-flex items-center gap-1.5">
                            <i class="fa-solid fa-file-excel"></i> Mẫu Excel (.xlsx)
                        </a>
                        <a href="{{ route('fitness.api.foods.template', ['format' => 'csv']) }}" class="px-3 py-1.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold transition inline-flex items-center gap-1.5">
                            <i class="fa-solid fa-file-csv"></i> Mẫu CSV (.csv)
                        </a>
                        <a href="{{ route('fitness.api.foods.template', ['format' => 'sql']) }}" class="px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition inline-flex items-center gap-1.5">
                            <i class="fa-solid fa-database"></i> Mẫu SQL (.sql)
                        </a>
                    </div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                        6 cột chuẩn trên 100g: <code class="font-mono text-orange-600 dark:text-orange-400">name, category, kcal_per_100g, protein_per_100g, carb_per_100g, fat_per_100g</code>. Trùng tên món cá nhân sẽ tự động cập nhật.
                    </p>
                </div>

                <!-- Chọn chế độ Excel hoặc SQL -->
                <div class="grid grid-cols-2 gap-1 bg-slate-100 dark:bg-slate-800 p-1 rounded-xl">
                    <button type="button" data-import-tab="excel" class="import-tab-btn py-2 rounded-lg text-xs font-bold transition">
                        <i class="fa-solid fa-file-excel mr-1"></i> File Excel / CSV
                    </button>
                    <button type="button" data-import-tab="sql" class="import-tab-btn py-2 rounded-lg text-xs font-bold transition">
                        <i class="fa-solid fa-code mr-1"></i> File / Câu lệnh SQL
                    </button>
                </div>

                <!-- FORM 1: EXCEL / CSV -->
                <form id="form-import-excel" class="space-y-3">
                    <div>
                        <label class="block text-xs font-bold mb-1.5">Chọn file Excel (.xlsx) hoặc CSV (.csv) *</label>
                        <input id="import-excel-file" type="file" accept=".xlsx,.csv,.txt" required
                            class="w-full px-3 py-2.5 rounded-xl border border-dashed border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-800 text-xs font-semibold file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-emerald-700 dark:file:bg-emerald-950 dark:file:text-emerald-300">
                    </div>
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold transition">
                        <i class="fa-solid fa-upload mr-1.5"></i> Tải lên & Nhập từ Excel / CSV
                    </button>
                </form>

                <!-- FORM 2: SQL -->
                <form id="form-import-sql" class="hidden space-y-3">
                    <div>
                        <label class="block text-xs font-bold mb-1.5">Tải lên file .sql (tùy chọn)</label>
                        <input id="import-sql-file" type="file" accept=".sql,.txt"
                            class="w-full px-3 py-2 rounded-xl border border-dashed border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-800 text-xs font-semibold file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 dark:file:bg-indigo-950 dark:file:text-indigo-300">
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="text-xs font-bold">Hoặc dán trực tiếp câu lệnh SQL INSERT</label>
                            <button type="button" id="btn-fill-sample-sql" class="text-[11px] font-bold text-indigo-600 dark:text-indigo-400 hover:underline">
                                Chèn SQL mẫu
                            </button>
                        </div>
                        <textarea id="import-sql-text" rows="6" placeholder="INSERT INTO foods (name, category, kcal_per_100g, protein_per_100g, carb_per_100g, fat_per_100g) VALUES ('Ức gà nướng mật ong', 'Đạm', 185, 29.5, 4.5, 4.8);"
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs font-mono leading-relaxed focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
                        <p class="text-[10px] text-slate-400 mt-1">
                            <i class="fa-solid fa-shield-halved text-emerald-500 mr-1"></i> Hệ thống chỉ phân tích cú pháp <code>INSERT INTO foods</code> an toàn và tự gắn <code>user_id</code> của bạn (không chạy SQL trực tiếp).
                        </p>
                    </div>
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold transition">
                        <i class="fa-solid fa-database mr-1.5"></i> Phân tích & Nhập từ SQL
                    </button>
                </form>

                <!-- Kết quả nhập -->
                <div id="import-result-box" class="hidden rounded-2xl p-3.5 text-xs space-y-1.5"></div>
            </div>
        </div>
    </div>

    <!-- Bootstrap Data from Laravel -->
    <script>
        window.__FITNESS_BOOTSTRAP__ = {
            todayVn: @json($todayVn),
            initialDay: @json($initialDay),
            apiBase: '/fitness/api',
            csrfToken: @json(csrf_token()),
            mealTypes: @json($mealTypes)
        };
    </script>
    <script src="{{ asset('js/fitness-tracker.js') }}"></script>
</body>
</html>
