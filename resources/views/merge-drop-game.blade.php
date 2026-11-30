<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Game Thả & Gộp Vật Thể - Siêu Dự Án</title>
    <meta name="description" content="Game thả và gộp vật thể vật lý đa giác với hình ảnh PNG xóa nền tùy chỉnh.">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700;800&display=swap" rel="stylesheet">

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Tailwind CSS (via CDN) -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Matter.js 2D Physics Engine -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/matter-js/0.19.0/matter.min.js"></script>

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
            font-family: var(--font-sans);
            background-color: #090a0f;
            color: #f8fafc;
            min-height: 100vh;
            overflow-x: hidden;
        }

        .font-mono {
            font-family: var(--font-mono);
        }

        /* Subtle Grid & Ambient Glow */
        .bg-grid-layer {
            position: fixed;
            inset: 0;
            background-size: 44px 44px;
            background-image:
                linear-gradient(to right, rgba(255, 255, 255, 0.025) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(255, 255, 255, 0.025) 1px, transparent 1px);
            pointer-events: none;
            z-index: 0;
        }

        .ambient-orb {
            position: fixed;
            top: -120px;
            left: 50%;
            transform: translateX(-50%);
            width: 680px;
            height: 420px;
            background: radial-gradient(circle, rgba(255, 85, 0, 0.16) 0%, rgba(255, 122, 0, 0.04) 48%, transparent 72%);
            filter: blur(60px);
            pointer-events: none;
            z-index: 0;
        }

        /* Glass Surfaces */
        .glass-panel {
            background: rgba(14, 16, 26, 0.82);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.09);
            box-shadow: 0 24px 48px -16px rgba(0, 0, 0, 0.75);
        }

        .glass-card {
            background: rgba(20, 23, 36, 0.72);
            border: 1px solid rgba(255, 255, 255, 0.08);
            transition: border-color 0.2s ease, transform 0.2s ease, background-color 0.2s ease;
        }

        .glass-card:hover {
            border-color: rgba(255, 122, 0, 0.45);
            background: rgba(26, 30, 46, 0.85);
        }

        .btn-orange {
            background: linear-gradient(135deg, #FF5500 0%, #FF7A00 100%);
            box-shadow: 0 0 24px -4px rgba(255, 85, 0, 0.65);
            transition: transform 0.2s ease, box-shadow 0.2s ease, filter 0.2s ease;
        }

        .btn-orange:hover {
            transform: translateY(-1px);
            box-shadow: 0 0 32px 0 rgba(255, 85, 0, 0.85);
            filter: brightness(1.06);
        }

        .btn-orange:active {
            transform: translateY(1px);
        }

        .btn-ghost {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.11);
            transition: all 0.2s ease;
        }

        .btn-ghost:hover {
            background: rgba(255, 255, 255, 0.11);
            border-color: rgba(255, 122, 0, 0.4);
            color: #fff;
        }

        /* Transparency Checkerboard for PNG Preview */
        .checkerboard {
            background-color: #161925;
            background-image:
                linear-gradient(45deg, rgba(255, 255, 255, 0.06) 25%, transparent 25%),
                linear-gradient(-45deg, rgba(255, 255, 255, 0.06) 25%, transparent 25%),
                linear-gradient(45deg, transparent 75%, rgba(255, 255, 255, 0.06) 75%),
                linear-gradient(-45deg, transparent 75%, rgba(255, 255, 255, 0.06) 75%);
            background-size: 14px 14px;
            background-position: 0 0, 0 7px, 7px -7px, -7px 0;
        }

        /* Drag-over highlight */
        .drop-active {
            border-color: #FF7A00 !important;
            background: rgba(255, 85, 0, 0.14) !important;
        }

        /* Game Arena Canvas Frame */
        .arena-frame {
            background: linear-gradient(180deg, rgba(13, 15, 24, 0.92) 0%, rgba(9, 10, 16, 0.98) 100%);
            border: 1.5px solid rgba(255, 255, 255, 0.11);
            box-shadow:
                0 28px 70px -15px rgba(0, 0, 0, 0.9),
                inset 0 1px 0 rgba(255, 255, 255, 0.06);
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, 0.2);
        }
        ::-webkit-scrollbar-thumb {
            background: rgba(255, 85, 0, 0.35);
            border-radius: 999px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 122, 0, 0.7);
        }

        /* Hide number input spinners */
        input[type=number]::-webkit-inner-spin-button,
        input[type=number]::-webkit-outer-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        input[type=number] {
            -moz-appearance: textfield;
        }
    </style>
</head>
<body>
    <div class="bg-grid-layer"></div>
    <div class="ambient-orb"></div>

    <!-- =====================================================================
         VIEW 1: SETUP SCREEN (Cài đặt cấp độ, hình ảnh PNG & số lượng thả)
         ===================================================================== -->
    <div id="setup-view" class="relative z-10 max-w-6xl mx-auto px-4 py-6 md:py-8">

        <!-- Compact Header -->
        <div class="flex items-center justify-between gap-4 mb-6">
            <div class="flex items-center gap-3">
                <a href="{{ route('home') }}" class="btn-ghost w-10 h-10 rounded-xl flex items-center justify-center text-slate-300" title="Về trang chủ">
                    <i class="fa-solid fa-arrow-left"></i>
                </a>
                <div>
                    <h1 class="text-xl md:text-2xl font-extrabold tracking-tight text-white flex items-center gap-2">
                        <span class="w-8 h-8 rounded-lg bg-gradient-to-tr from-[#FF5500] to-[#FF8A00] inline-flex items-center justify-center text-sm shadow-lg shadow-[#FF5500]/30">
                            <i class="fa-solid fa-cubes-stacked"></i>
                        </span>
                        <span>Game Thả & Gộp Vật Thể</span>
                    </h1>
                </div>
            </div>

            <button id="btn-start-top" type="button" class="btn-orange px-6 py-2.5 rounded-xl font-bold text-sm text-white flex items-center gap-2">
                <i class="fa-solid fa-play text-xs"></i>
                <span>Bắt đầu</span>
            </button>
        </div>

        <!-- Main Setup Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

            <!-- Left Column: Item Image Configuration -->
            <div class="lg:col-span-8 space-y-5">

                <!-- Controls Bar: Level Count & Drop Amount -->
                <div class="glass-panel rounded-2xl p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-2 gap-4">

                    <!-- Number of Levels -->
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-bold uppercase tracking-wider text-slate-400">
                                Số cấp Item
                            </label>
                            <span id="level-count-badge" class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-[#FF5500]/15 text-[#FF7A00] border border-[#FF5500]/30">
                                6 cấp
                            </span>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" id="btn-level-dec" class="btn-ghost w-10 h-10 rounded-xl flex items-center justify-center text-slate-200 font-bold">
                                <i class="fa-solid fa-minus text-xs"></i>
                            </button>
                            <input type="range" id="input-level-range" min="3" max="10" value="6" class="flex-1 accent-[#FF5500] cursor-pointer">
                            <button type="button" id="btn-level-inc" class="btn-ghost w-10 h-10 rounded-xl flex items-center justify-center text-slate-200 font-bold">
                                <i class="fa-solid fa-plus text-xs"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Number of Item 1 to Drop -->
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <label for="input-drop-count" class="text-xs font-bold uppercase tracking-wider text-slate-400">
                                Số lượng Item 1 thả rơi
                            </label>
                            <div class="flex items-center gap-1">
                                <button type="button" class="preset-drop text-[11px] font-mono px-2 py-0.5 rounded bg-white/5 hover:bg-[#FF5500]/20 hover:text-[#FF7A00] text-slate-300 border border-white/10 transition" data-val="8">8</button>
                                <button type="button" class="preset-drop text-[11px] font-mono px-2 py-0.5 rounded bg-white/5 hover:bg-[#FF5500]/20 hover:text-[#FF7A00] text-slate-300 border border-white/10 transition" data-val="16">16</button>
                                <button type="button" class="preset-drop text-[11px] font-mono px-2 py-0.5 rounded bg-white/5 hover:bg-[#FF5500]/20 hover:text-[#FF7A00] text-slate-300 border border-white/10 transition" data-val="32">32</button>
                                <button type="button" class="preset-drop text-[11px] font-mono px-2 py-0.5 rounded bg-white/5 hover:bg-[#FF5500]/20 hover:text-[#FF7A00] text-slate-300 border border-white/10 transition" data-val="64">64</button>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" id="btn-drop-dec" class="btn-ghost w-10 h-10 rounded-xl flex items-center justify-center text-slate-200">
                                <i class="fa-solid fa-minus text-xs"></i>
                            </button>
                            <input type="number" id="input-drop-count" min="2" max="512" value="16"
                                   class="flex-1 h-10 px-3 rounded-xl bg-black/40 border border-white/15 focus:border-[#FF7A00] focus:outline-none text-center font-mono font-bold text-white text-base">
                            <button type="button" id="btn-drop-inc" class="btn-ghost w-10 h-10 rounded-xl flex items-center justify-center text-slate-200">
                                <i class="fa-solid fa-plus text-xs"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Item Image Upload Grid -->
                <div class="glass-panel rounded-2xl p-4 sm:p-5">
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                        <div class="flex items-center gap-2">
                            <i class="fa-regular fa-images text-[#FF7A00]"></i>
                            <h2 class="text-sm font-bold text-white uppercase tracking-wider">Cài đặt hình ảnh Item (1 → <span id="max-level-label">6</span>)</h2>
                        </div>
                        <label class="inline-flex items-center gap-2 text-xs text-slate-300 cursor-pointer select-none">
                            <input type="checkbox" id="toggle-auto-bg" checked class="accent-[#FF5500] w-3.5 h-3.5 rounded">
                            <span>Tự động xóa nền đơn sắc</span>
                        </label>
                    </div>

                    <div id="items-grid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                        <!-- Dynamically rendered item cards -->
                    </div>
                </div>

            </div>

            <!-- Right Column: Hint Table & Start Button -->
            <div class="lg:col-span-4 space-y-5">

                <!-- Hint Table: How many Item 1 needed for Item X -->
                <div class="glass-panel rounded-2xl p-4 sm:p-5">
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-table-list text-[#FF7A00]"></i>
                            <h2 class="text-sm font-bold text-white uppercase tracking-wider">Bảng gợi ý gộp</h2>
                        </div>
                        <span class="text-[11px] font-mono text-slate-400">2×Lv(n) = Lv(n+1)</span>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-white/10">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-white/[0.04] text-[11px] uppercase tracking-wider text-slate-400">
                                    <th class="py-2 px-3 font-semibold">Mục tiêu</th>
                                    <th class="py-2 px-3 font-semibold text-right">Cần Item 1</th>
                                </tr>
                            </thead>
                            <tbody id="hint-table-body" class="divide-y divide-white/[0.06] text-sm">
                                <!-- Dynamically rendered hint rows -->
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Start CTA -->
                <button id="btn-start-main" type="button" class="btn-orange w-full py-3.5 rounded-2xl font-extrabold text-base text-white flex items-center justify-center gap-2.5">
                    <i class="fa-solid fa-play"></i>
                    <span>Bắt đầu thả</span>
                </button>
            </div>
        </div>
    </div>


    <!-- =====================================================================
         VIEW 2: MINIMALIST GAMEPLAY SCREEN (Giao diện tối giản khi chơi)
         ===================================================================== -->
    <div id="game-view" class="hidden fixed inset-0 z-20 flex flex-col items-center justify-center p-3 sm:p-4">

        <!-- Minimal Top HUD Bar -->
        <div class="w-full max-w-[480px] flex items-center justify-between gap-2 mb-3">
            <!-- Left: Home & Setup -->
            <div class="flex items-center gap-1.5">
                <a href="{{ route('home') }}" class="btn-ghost w-9 h-9 rounded-xl flex items-center justify-center text-slate-300 text-xs" title="Trang chủ">
                    <i class="fa-solid fa-house"></i>
                </a>
                <button type="button" id="btn-open-setup" class="btn-ghost w-9 h-9 rounded-xl flex items-center justify-center text-slate-300 text-xs" title="Cài đặt">
                    <i class="fa-solid fa-sliders"></i>
                </button>
            </div>

            <!-- Center: Compact Live Counters -->
            <div class="flex items-center gap-2">
                <!-- Drops Remaining -->
                <div class="glass-panel px-3 py-1.5 rounded-xl flex items-center gap-2">
                    <img id="hud-item1-thumb" src="" alt="" class="w-4 h-4 object-contain">
                    <span id="hud-drop-progress" class="font-mono text-xs font-bold text-white">0 / 16</span>
                </div>

                <!-- Highest Level Reached -->
                <div class="glass-panel px-3 py-1.5 rounded-xl flex items-center gap-1.5">
                    <img id="hud-best-thumb" src="" alt="" class="w-4 h-4 object-contain">
                    <span id="hud-best-level" class="font-mono text-xs font-bold text-[#FF7A00]">Lv.1</span>
                </div>
            </div>

            <!-- Right: Speed, Sound, Restart -->
            <div class="flex items-center gap-1.5">
                <button type="button" id="btn-speed-toggle" class="btn-ghost h-9 px-2.5 rounded-xl flex items-center justify-center font-mono text-xs font-bold text-slate-200" title="Tốc độ">
                    1x
                </button>
                <button type="button" id="btn-sound-toggle" class="btn-ghost w-9 h-9 rounded-xl flex items-center justify-center text-slate-300 text-xs" title="Âm thanh">
                    <i class="fa-solid fa-volume-high"></i>
                </button>
                <button type="button" id="btn-restart-game" class="btn-ghost w-9 h-9 rounded-xl flex items-center justify-center text-slate-300 text-xs" title="Chơi lại">
                    <i class="fa-solid fa-rotate-right"></i>
                </button>
            </div>
        </div>

        <!-- Physics Box Arena -->
        <div class="relative w-full max-w-[480px] flex-1 max-h-[640px] flex items-center justify-center">
            <div id="arena-container" class="arena-frame relative rounded-2xl overflow-hidden w-full h-full flex items-center justify-center">
                <canvas id="game-canvas" class="block w-full h-full"></canvas>

                <!-- 5-Second Settle Countdown Pill -->
                <div id="settle-timer-pill" class="hidden absolute top-3.5 right-3.5 px-3 py-1.5 rounded-full bg-black/75 border border-[#FF7A00]/60 backdrop-blur-md flex items-center gap-2 shadow-lg">
                    <span class="w-2 h-2 rounded-full bg-[#FF5500] animate-ping"></span>
                    <span id="settle-timer-text" class="font-mono text-sm font-extrabold text-[#FF7A00]">5.0s</span>
                </div>

                <!-- Result Overlay (Shown after 5s settle ends) -->
                <div id="result-overlay" class="hidden absolute inset-0 bg-black/75 backdrop-blur-md flex items-center justify-center p-5 z-30">
                    <div class="glass-panel rounded-2xl p-6 w-full max-w-[340px] text-center border border-[#FF5500]/40 space-y-5">
                        <div class="space-y-1">
                            <span class="text-[11px] font-mono uppercase tracking-widest text-[#FF7A00] font-bold">Hoàn thành</span>
                            <h3 id="result-title" class="text-xl font-extrabold text-white">Đạt cấp tối đa: Item 1</h3>
                        </div>

                        <!-- Best Item Showcase -->
                        <div class="flex flex-col items-center justify-center py-2">
                            <div class="w-24 h-24 rounded-2xl bg-white/[0.04] border border-white/10 flex items-center justify-center p-3 shadow-inner">
                                <img id="result-best-img" src="" alt="" class="max-w-full max-h-full object-contain drop-shadow-[0_6px_16px_rgba(255,85,0,0.45)]">
                            </div>
                        </div>

                        <!-- Remaining Items Summary -->
                        <div id="result-breakdown" class="flex flex-wrap items-center justify-center gap-2">
                            <!-- Filled dynamically -->
                        </div>

                        <!-- Action Buttons -->
                        <div class="grid grid-cols-2 gap-2.5 pt-1">
                            <button type="button" id="btn-result-setup" class="btn-ghost py-2.5 rounded-xl text-sm font-bold text-slate-200 flex items-center justify-center gap-1.5">
                                <i class="fa-solid fa-sliders text-xs"></i>
                                <span>Cài đặt</span>
                            </button>
                            <button type="button" id="btn-result-replay" class="btn-orange py-2.5 rounded-xl text-sm font-bold text-white flex items-center justify-center gap-1.5">
                                <i class="fa-solid fa-rotate-right text-xs"></i>
                                <span>Chơi lại</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Hidden reusable file input -->
    <input type="file" id="hidden-file-input" accept="image/png,image/webp,image/jpeg,image/gif" class="hidden">

    <script>
    (function () {
        'use strict';

        const { Engine, World, Bodies, Body, Composite, Events, Vertices, Vector } = Matter;

        // =====================================================================
        // 1. CONFIGURATION & STATE
        // =====================================================================
        const MAX_SUPPORTED_LEVELS = 10;
        const LOGICAL_W = 460;
        const LOGICAL_H = 600;
        const WALL_THICKNESS = 48;
        const DROPPER_X = LOGICAL_W / 2;
        const DROPPER_Y = 38;
        const SETTLE_DURATION_MS = 5000;

        const DEFAULT_PALETTES = [
            { fill: '#38bdf8', stroke: '#e0f2fe', shape: 'diamond' },   // Lv 1
            { fill: '#34d399', stroke: '#d1fae5', shape: 'triangle' },  // Lv 2
            { fill: '#facc15', stroke: '#fef9c3', shape: 'pentagon' },  // Lv 3
            { fill: '#fb923c', stroke: '#ffedd5', shape: 'hexagon' },   // Lv 4
            { fill: '#f43f5e', stroke: '#ffe4e6', shape: 'star5' },     // Lv 5
            { fill: '#c084fc', stroke: '#f3e8ff', shape: 'shield' },    // Lv 6
            { fill: '#22d3ee', stroke: '#cffafe', shape: 'crystal' },   // Lv 7
            { fill: '#f97316', stroke: '#ffedd5', shape: 'crown' },     // Lv 8
            { fill: '#ec4899', stroke: '#fce7f3', shape: 'star6' },     // Lv 9
            { fill: '#fbbf24', stroke: '#fef3c7', shape: 'trophy' },    // Lv 10
        ];

        const state = {
            levelCount: 6,
            dropCount: 16,
            autoRemoveBg: true,
            soundEnabled: true,
            speedMultiplier: 1,
            activeUploadIndex: -1,
            // Array of processed item definitions (length MAX_SUPPORTED_LEVELS)
            // Each: { dataUrl, img, aspectRatio, normHull, isCustom, color }
            items: new Array(MAX_SUPPORTED_LEVELS).fill(null),
        };

        // =====================================================================
        // 2. SOUND SYNTHESIZER (Subtle Web Audio Chimes)
        // =====================================================================
        let audioCtx = null;
        function playTone(freq, duration = 0.09, type = 'sine', gainVal = 0.08) {
            if (!state.soundEnabled) return;
            try {
                if (!audioCtx) {
                    const Ctx = window.AudioContext || window.webkitAudioContext;
                    audioCtx = new Ctx();
                }
                if (audioCtx.state === 'suspended') audioCtx.resume();
                const osc = audioCtx.createOscillator();
                const gain = audioCtx.createGain();
                osc.type = type;
                osc.frequency.setValueAtTime(freq, audioCtx.currentTime);
                osc.frequency.exponentialRampToValueAtTime(freq * 1.25, audioCtx.currentTime + duration);
                gain.gain.setValueAtTime(gainVal, audioCtx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + duration);
                osc.connect(gain);
                gain.connect(audioCtx.destination);
                osc.start();
                osc.stop(audioCtx.currentTime + duration);
            } catch (_) {}
        }

        function playMergeSound(newLevel) {
            const baseFreq = 260 + newLevel * 65;
            playTone(baseFreq, 0.13, 'triangle', 0.11);
        }

        function playDropSound() {
            playTone(190 + Math.random() * 40, 0.045, 'sine', 0.04);
        }

        // =====================================================================
        // 3. IMAGE PROCESSING: BACKGROUND REMOVAL, AUTO-TRIM & CONVEX HULL
        // =====================================================================

        // Andrew's Monotone Chain 2D Convex Hull
        function computeConvexHull(points) {
            if (points.length < 3) return points;
            const pts = points.slice().sort((a, b) => (a.x === b.x ? a.y - b.y : a.x - b.x));
            const cross = (o, a, b) => (a.x - o.x) * (b.y - o.y) - (a.y - o.y) * (b.x - o.x);

            const lower = [];
            for (const p of pts) {
                while (lower.length >= 2 && cross(lower[lower.length - 2], lower[lower.length - 1], p) <= 0) {
                    lower.pop();
                }
                lower.push(p);
            }
            const upper = [];
            for (let i = pts.length - 1; i >= 0; i--) {
                const p = pts[i];
                while (upper.length >= 2 && cross(upper[upper.length - 2], upper[upper.length - 1], p) <= 0) {
                    upper.pop();
                }
                upper.push(p);
            }
            upper.pop();
            lower.pop();
            return lower.concat(upper);
        }

        // Simplify convex hull to at most maxVerts by removing smallest-area-impact vertex
        function simplifyHull(hull, maxVerts = 14) {
            let pts = hull.slice();
            while (pts.length > maxVerts) {
                let minArea = Infinity;
                let removeIdx = 0;
                const n = pts.length;
                for (let i = 0; i < n; i++) {
                    const prev = pts[(i - 1 + n) % n];
                    const curr = pts[i];
                    const next = pts[(i + 1) % n];
                    const area = Math.abs(
                        (prev.x * (curr.y - next.y) + curr.x * (next.y - prev.y) + next.x * (prev.y - curr.y)) * 0.5
                    );
                    if (area < minArea) {
                        minArea = area;
                        removeIdx = i;
                    }
                }
                pts.splice(removeIdx, 1);
            }
            return pts;
        }

        // Flood-fill solid background removal from image edges (only if corners are opaque)
        function removeSolidBackground(imageData) {
            const { data, width, height } = imageData;
            const idx = (x, y) => (y * width + x) * 4;

            const corners = [
                [0, 0],
                [width - 1, 0],
                [0, height - 1],
                [width - 1, height - 1]
            ];

            // Check if image already has transparent corners -> keep PNG alpha intact
            let opaqueCorners = 0;
            let rSum = 0, gSum = 0, bSum = 0;
            for (const [cx, cy] of corners) {
                const i = idx(cx, cy);
                if (data[i + 3] > 200) {
                    opaqueCorners++;
                    rSum += data[i];
                    gSum += data[i + 1];
                    bSum += data[i + 2];
                }
            }
            if (opaqueCorners < 3) return; // Already transparent background

            const bgR = rSum / opaqueCorners;
            const bgG = gSum / opaqueCorners;
            const bgB = bSum / opaqueCorners;
            const toleranceSq = 46 * 46;

            const visited = new Uint8Array(width * height);
            const queue = [];

            const tryEnqueue = (x, y) => {
                if (x < 0 || x >= width || y < 0 || y >= height) return;
                const pos = y * width + x;
                if (visited[pos]) return;
                const i = pos * 4;
                const dr = data[i] - bgR;
                const dg = data[i + 1] - bgG;
                const db = data[i + 2] - bgB;
                if (data[i + 3] < 20 || (dr * dr + dg * dg + db * db) <= toleranceSq) {
                    visited[pos] = 1;
                    queue.push(pos);
                }
            };

            for (let x = 0; x < width; x++) {
                tryEnqueue(x, 0);
                tryEnqueue(x, height - 1);
            }
            for (let y = 0; y < height; y++) {
                tryEnqueue(0, y);
                tryEnqueue(width - 1, y);
            }

            let head = 0;
            while (head < queue.length) {
                const pos = queue[head++];
                data[pos * 4 + 3] = 0;
                const x = pos % width;
                const y = (pos - x) / width;
                tryEnqueue(x + 1, y);
                tryEnqueue(x - 1, y);
                tryEnqueue(x, y + 1);
                tryEnqueue(x, y - 1);
            }
        }

        // Process any loaded HTMLImageElement into cropped transparent PNG + normalized convex hull
        function processImageToItem(img, allowBgRemoval, isCustom, color) {
            return new Promise((resolve) => {
                const MAX_DIM = 220;
                let w = img.naturalWidth || img.width;
                let h = img.naturalHeight || img.height;
                const scale = Math.min(1, MAX_DIM / Math.max(w, h));
                w = Math.max(8, Math.round(w * scale));
                h = Math.max(8, Math.round(h * scale));

                const off = document.createElement('canvas');
                off.width = w;
                off.height = h;
                const octx = off.getContext('2d', { willReadFrequently: true });
                octx.drawImage(img, 0, 0, w, h);

                const imgData = octx.getImageData(0, 0, w, h);
                if (allowBgRemoval) {
                    removeSolidBackground(imgData);
                    octx.putImageData(imgData, 0, 0);
                }

                // Auto-trim to non-transparent bounding box
                const { data } = imgData;
                let minX = w, maxX = 0, minY = h, maxY = 0;
                let foundOpaque = false;

                for (let y = 0; y < h; y++) {
                    for (let x = 0; x < w; x++) {
                        if (data[(y * w + x) * 4 + 3] > 24) {
                            foundOpaque = true;
                            if (x < minX) minX = x;
                            if (x > maxX) maxX = x;
                            if (y < minY) minY = y;
                            if (y > maxY) maxY = y;
                        }
                    }
                }

                if (!foundOpaque) {
                    minX = 0; maxX = w - 1; minY = 0; maxY = h - 1;
                }

                const cropW = Math.max(4, maxX - minX + 1);
                const cropH = Math.max(4, maxY - minY + 1);

                const trimmed = document.createElement('canvas');
                trimmed.width = cropW;
                trimmed.height = cropH;
                const tctx = trimmed.getContext('2d', { willReadFrequently: true });
                tctx.drawImage(off, minX, minY, cropW, cropH, 0, 0, cropW, cropH);

                // Extract silhouette boundary points from cropped image
                const tData = tctx.getImageData(0, 0, cropW, cropH).data;
                const boundaryPts = [];
                const step = Math.max(1, Math.floor(Math.max(cropW, cropH) / 64));

                for (let y = 0; y < cropH; y += step) {
                    let left = -1, right = -1;
                    for (let x = 0; x < cropW; x++) {
                        if (tData[(y * cropW + x) * 4 + 3] > 28) {
                            left = x;
                            break;
                        }
                    }
                    if (left !== -1) {
                        for (let x = cropW - 1; x >= left; x--) {
                            if (tData[(y * cropW + x) * 4 + 3] > 28) {
                                right = x;
                                break;
                            }
                        }
                        boundaryPts.push({ x: left, y });
                        if (right !== left) boundaryPts.push({ x: right, y });
                    }
                }

                for (let x = 0; x < cropW; x += step) {
                    let top = -1, bottom = -1;
                    for (let y = 0; y < cropH; y++) {
                        if (tData[(y * cropW + x) * 4 + 3] > 28) {
                            top = y;
                            break;
                        }
                    }
                    if (top !== -1) {
                        for (let y = cropH - 1; y >= top; y--) {
                            if (tData[(y * cropW + x) * 4 + 3] > 28) {
                                bottom = y;
                                break;
                            }
                        }
                        boundaryPts.push({ x, y: top });
                        if (bottom !== top) boundaryPts.push({ x, y: bottom });
                    }
                }

                let hull = computeConvexHull(boundaryPts);
                hull = simplifyHull(hull, 14);

                // Normalize hull coordinates to [-0.5, 0.5] relative to cropped image center
                let normHull;
                if (hull.length >= 3) {
                    normHull = hull.map(p => ({
                        x: (p.x / cropW) - 0.5,
                        y: (p.y / cropH) - 0.5
                    }));
                } else {
                    normHull = [
                        { x: -0.45, y: -0.45 },
                        { x: 0.45, y: -0.45 },
                        { x: 0.45, y: 0.45 },
                        { x: -0.45, y: 0.45 }
                    ];
                }

                const dataUrl = trimmed.toDataURL('image/png');
                const finalImg = new Image();
                finalImg.onload = () => {
                    resolve({
                        dataUrl,
                        img: finalImg,
                        aspectRatio: cropW / cropH,
                        normHull,
                        isCustom,
                        color
                    });
                };
                finalImg.src = dataUrl;
            });
        }

        // Generate crisp default polygon transparent PNGs for each level
        function generateDefaultSprite(levelIndex) {
            const palette = DEFAULT_PALETTES[levelIndex % DEFAULT_PALETTES.length];
            const size = 180;
            const c = document.createElement('canvas');
            c.width = size;
            c.height = size;
            const ctx = c.getContext('2d');
            const cx = size / 2;
            const cy = size / 2;

            ctx.save();
            ctx.translate(cx, cy);

            const drawPoly = (sides, r, rot = -Math.PI / 2) => {
                ctx.beginPath();
                for (let i = 0; i < sides; i++) {
                    const a = rot + (i * Math.PI * 2) / sides;
                    const x = Math.cos(a) * r;
                    const y = Math.sin(a) * r;
                    if (i === 0) ctx.moveTo(x, y);
                    else ctx.lineTo(x, y);
                }
                ctx.closePath();
            };

            const drawStar = (points, outerR, innerR) => {
                ctx.beginPath();
                for (let i = 0; i < points * 2; i++) {
                    const r = i % 2 === 0 ? outerR : innerR;
                    const a = -Math.PI / 2 + (i * Math.PI) / points;
                    const x = Math.cos(a) * r;
                    const y = Math.sin(a) * r;
                    if (i === 0) ctx.moveTo(x, y);
                    else ctx.lineTo(x, y);
                }
                ctx.closePath();
            };

            switch (palette.shape) {
                case 'diamond':
                    ctx.beginPath();
                    ctx.moveTo(0, -76);
                    ctx.lineTo(62, 0);
                    ctx.lineTo(0, 76);
                    ctx.lineTo(-62, 0);
                    ctx.closePath();
                    break;
                case 'triangle':
                    drawPoly(3, 78, -Math.PI / 2);
                    break;
                case 'pentagon':
                    drawPoly(5, 74, -Math.PI / 2);
                    break;
                case 'hexagon':
                    drawPoly(6, 74, -Math.PI / 6);
                    break;
                case 'star5':
                    drawStar(5, 78, 38);
                    break;
                case 'shield':
                    ctx.beginPath();
                    ctx.moveTo(0, -76);
                    ctx.lineTo(66, -48);
                    ctx.lineTo(54, 24);
                    ctx.lineTo(0, 78);
                    ctx.lineTo(-54, 24);
                    ctx.lineTo(-66, -48);
                    ctx.closePath();
                    break;
                case 'crystal':
                    ctx.beginPath();
                    ctx.moveTo(0, -80);
                    ctx.lineTo(44, -32);
                    ctx.lineTo(52, 32);
                    ctx.lineTo(0, 80);
                    ctx.lineTo(-52, 32);
                    ctx.lineTo(-44, -32);
                    ctx.closePath();
                    break;
                case 'crown':
                    ctx.beginPath();
                    ctx.moveTo(-68, 52);
                    ctx.lineTo(-74, -32);
                    ctx.lineTo(-28, 6);
                    ctx.lineTo(0, -64);
                    ctx.lineTo(28, 6);
                    ctx.lineTo(74, -32);
                    ctx.lineTo(68, 52);
                    ctx.closePath();
                    break;
                case 'star6':
                    drawStar(6, 78, 44);
                    break;
                case 'trophy':
                default:
                    ctx.beginPath();
                    ctx.moveTo(-58, -68);
                    ctx.lineTo(58, -68);
                    ctx.lineTo(46, 12);
                    ctx.lineTo(18, 36);
                    ctx.lineTo(42, 68);
                    ctx.lineTo(-42, 68);
                    ctx.lineTo(-18, 36);
                    ctx.lineTo(-46, 12);
                    ctx.closePath();
                    break;
            }

            const grad = ctx.createLinearGradient(-60, -70, 60, 75);
            grad.addColorStop(0, palette.stroke);
            grad.addColorStop(0.28, palette.fill);
            grad.addColorStop(1, '#0f172a');

            ctx.fillStyle = grad;
            ctx.fill();
            ctx.lineWidth = 6;
            ctx.lineJoin = 'round';
            ctx.strokeStyle = palette.stroke;
            ctx.stroke();

            // Level number badge in center
            ctx.fillStyle = '#ffffff';
            ctx.font = '800 44px "JetBrains Mono", monospace';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.shadowColor = 'rgba(0,0,0,0.65)';
            ctx.shadowBlur = 8;
            ctx.fillText(String(levelIndex + 1), 0, 3);
            ctx.restore();

            const img = new Image();
            return new Promise((resolve) => {
                img.onload = async () => {
                    const processed = await processImageToItem(img, false, false, palette.fill);
                    resolve(processed);
                };
                img.src = c.toDataURL('image/png');
            });
        }

        // =====================================================================
        // 4. SETUP UI RENDERING & INTERACTIONS
        // =====================================================================
        const elSetupView = document.getElementById('setup-view');
        const elGameView = document.getElementById('game-view');
        const elItemsGrid = document.getElementById('items-grid');
        const elHintBody = document.getElementById('hint-table-body');
        const elLevelRange = document.getElementById('input-level-range');
        const elLevelBadge = document.getElementById('level-count-badge');
        const elMaxLevelLabel = document.getElementById('max-level-label');
        const elDropInput = document.getElementById('input-drop-count');
        const elAutoBg = document.getElementById('toggle-auto-bg');
        const elFileInput = document.getElementById('hidden-file-input');

        function renderSetupUI() {
            elLevelRange.value = state.levelCount;
            elLevelBadge.textContent = `${state.levelCount} cấp`;
            elMaxLevelLabel.textContent = String(state.levelCount);
            elDropInput.value = state.dropCount;

            // Render Item Cards
            elItemsGrid.innerHTML = '';
            for (let i = 0; i < state.levelCount; i++) {
                const item = state.items[i];
                const card = document.createElement('div');
                card.className = 'glass-card rounded-xl p-2.5 flex flex-col gap-2 cursor-pointer relative group';
                card.dataset.index = String(i);

                card.innerHTML = `
                    <div class="flex items-center justify-between">
                        <span class="font-mono text-[11px] font-bold px-1.5 py-0.5 rounded bg-white/[0.06] text-slate-200">
                            Item ${i + 1}
                        </span>
                        ${item.isCustom ? `
                            <button type="button" class="btn-reset-item w-6 h-6 rounded-md bg-rose-500/15 hover:bg-rose-500/30 text-rose-300 flex items-center justify-center text-[10px] transition" title="Khôi phục mặc định" data-index="${i}">
                                <i class="fa-solid fa-rotate-left"></i>
                            </button>
                        ` : `
                            <span class="text-[10px] text-slate-500 font-medium">PNG</span>
                        `}
                    </div>
                    <div class="checkerboard rounded-lg h-24 flex items-center justify-center p-2.5 overflow-hidden relative">
                        <img src="${item.dataUrl}" alt="Item ${i + 1}" class="max-w-full max-h-full object-contain drop-shadow-md transition-transform group-hover:scale-105">
                        <div class="absolute inset-0 bg-black/55 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                            <span class="text-[11px] font-bold text-white flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#FF5500]">
                                <i class="fa-solid fa-upload text-[10px]"></i> Đổi ảnh
                            </span>
                        </div>
                    </div>
                `;

                // Click to upload
                card.addEventListener('click', (e) => {
                    if (e.target.closest('.btn-reset-item')) return;
                    state.activeUploadIndex = i;
                    elFileInput.value = '';
                    elFileInput.click();
                });

                // Drag & drop PNG directly onto card
                card.addEventListener('dragover', (e) => {
                    e.preventDefault();
                    card.classList.add('drop-active');
                });
                card.addEventListener('dragleave', () => card.classList.remove('drop-active'));
                card.addEventListener('drop', (e) => {
                    e.preventDefault();
                    card.classList.remove('drop-active');
                    const file = e.dataTransfer?.files?.[0];
                    if (file && file.type.startsWith('image/')) {
                        handleImageUpload(i, file);
                    }
                });

                const resetBtn = card.querySelector('.btn-reset-item');
                if (resetBtn) {
                    resetBtn.addEventListener('click', async (e) => {
                        e.stopPropagation();
                        state.items[i] = await generateDefaultSprite(i);
                        renderSetupUI();
                    });
                }

                elItemsGrid.appendChild(card);
            }

            // Render Hint Table (2^(level-1) Item 1 needed to reach Item X)
            elHintBody.innerHTML = '';
            for (let i = 0; i < state.levelCount; i++) {
                const item = state.items[i];
                const needed = Math.pow(2, i);
                const tr = document.createElement('tr');
                tr.className = 'hover:bg-white/[0.04] transition cursor-pointer';
                tr.title = `Nhấn để đặt số lượng thả = ${needed}`;
                tr.innerHTML = `
                    <td class="py-2 px-3">
                        <div class="flex items-center gap-2.5">
                            <div class="w-7 h-7 rounded-lg checkerboard flex items-center justify-center p-1 flex-shrink-0 border border-white/10">
                                <img src="${item.dataUrl}" alt="" class="max-w-full max-h-full object-contain">
                            </div>
                            <span class="font-semibold text-slate-200 text-xs">Item ${i + 1}</span>
                        </div>
                    </td>
                    <td class="py-2 px-3 text-right">
                        <span class="font-mono font-bold text-xs ${i === state.levelCount - 1 ? 'text-[#FF7A00]' : 'text-slate-200'}">
                            ${needed.toLocaleString('vi-VN')}
                        </span>
                    </td>
                `;
                tr.addEventListener('click', () => {
                    const clamped = Math.max(2, Math.min(512, needed));
                    state.dropCount = clamped;
                    elDropInput.value = clamped;
                });
                elHintBody.appendChild(tr);
            }
        }

        function handleImageUpload(index, file) {
            const reader = new FileReader();
            reader.onload = (ev) => {
                const img = new Image();
                img.onload = async () => {
                    const palette = DEFAULT_PALETTES[index % DEFAULT_PALETTES.length];
                    state.items[index] = await processImageToItem(img, state.autoRemoveBg, true, palette.fill);
                    renderSetupUI();
                };
                img.src = ev.target.result;
            };
            reader.readAsDataURL(file);
        }

        elFileInput.addEventListener('change', (e) => {
            const file = e.target.files?.[0];
            if (file && state.activeUploadIndex >= 0) {
                handleImageUpload(state.activeUploadIndex, file);
            }
        });

        elLevelRange.addEventListener('input', () => {
            state.levelCount = parseInt(elLevelRange.value, 10);
            renderSetupUI();
        });
        document.getElementById('btn-level-dec').addEventListener('click', () => {
            state.levelCount = Math.max(3, state.levelCount - 1);
            renderSetupUI();
        });
        document.getElementById('btn-level-inc').addEventListener('click', () => {
            state.levelCount = Math.min(MAX_SUPPORTED_LEVELS, state.levelCount + 1);
            renderSetupUI();
        });

        elDropInput.addEventListener('change', () => {
            let v = parseInt(elDropInput.value, 10);
            if (isNaN(v)) v = 16;
            state.dropCount = Math.max(2, Math.min(512, v));
            elDropInput.value = state.dropCount;
        });
        document.getElementById('btn-drop-dec').addEventListener('click', () => {
            state.dropCount = Math.max(2, state.dropCount - 1);
            elDropInput.value = state.dropCount;
        });
        document.getElementById('btn-drop-inc').addEventListener('click', () => {
            state.dropCount = Math.min(512, state.dropCount + 1);
            elDropInput.value = state.dropCount;
        });
        document.querySelectorAll('.preset-drop').forEach(btn => {
            btn.addEventListener('click', () => {
                state.dropCount = parseInt(btn.dataset.val, 10);
                elDropInput.value = state.dropCount;
            });
        });

        elAutoBg.addEventListener('change', () => {
            state.autoRemoveBg = elAutoBg.checked;
        });

        // =====================================================================
        // 5. PHYSICS GAME ENGINE (Matter.js + Custom Polygon PNG Renderer)
        // =====================================================================
        const canvas = document.getElementById('game-canvas');
        const ctx = canvas.getContext('2d');
        const elHudItem1Thumb = document.getElementById('hud-item1-thumb');
        const elHudDropProgress = document.getElementById('hud-drop-progress');
        const elHudBestThumb = document.getElementById('hud-best-thumb');
        const elHudBestLevel = document.getElementById('hud-best-level');
        const elSettlePill = document.getElementById('settle-timer-pill');
        const elSettleText = document.getElementById('settle-timer-text');
        const elResultOverlay = document.getElementById('result-overlay');
        const elResultTitle = document.getElementById('result-title');
        const elResultBestImg = document.getElementById('result-best-img');
        const elResultBreakdown = document.getElementById('result-breakdown');

        let engine = null;
        let rafId = null;
        let lastFrameTime = 0;

        let gameState = {
            phase: 'IDLE', // 'DROPPING' | 'SETTLING' | 'FINISHED'
            droppedCount: 0,
            totalToDrop: 16,
            dropTimerMs: 0,
            dropIntervalMs: 220,
            settleRemainingMs: SETTLE_DURATION_MS,
            highestLevel: 1,
            dropperRecoil: 0,
            mergingBodyIds: new Set(),
            mergingPairs: [],
            particles: [],
            rings: [],
        };

        // Compute visual/physics target size for a given 1-based level
        function getLevelTargetSize(level) {
            const minSize = 38;
            const maxSize = Math.min(118, 56 + state.levelCount * 7);
            if (state.levelCount <= 1) return minSize;
            const t = (level - 1) / (state.levelCount - 1);
            return minSize + (maxSize - minSize) * Math.pow(t, 0.85);
        }

        // Create a Matter.js rigid body matching the item's exact convex hull
        function createItemBody(level, x, y, initialAngle, angularVel, isMergedSpawn = false) {
            const itemDef = state.items[level - 1];
            const targetSize = getLevelTargetSize(level);
            const ar = itemDef.aspectRatio || 1;

            // Preserve aspect ratio while keeping area balanced
            let drawW, drawH;
            if (ar >= 1) {
                drawW = targetSize * Math.min(1.25, Math.sqrt(ar));
                drawH = drawW / ar;
            } else {
                drawH = targetSize * Math.min(1.25, Math.sqrt(1 / ar));
                drawW = drawH * ar;
            }

            // Build scaled hull vertices in image-centered coordinates
            const scaledVerts = itemDef.normHull.map(v => ({
                x: v.x * drawW,
                y: v.y * drawH
            }));
            Vertices.clockwiseSort(scaledVerts);

            const centroid = Vertices.centre(scaledVerts);

            const bodyOptions = {
                restitution: 0.44,
                friction: 0.34,
                frictionStatic: 0.45,
                frictionAir: 0.007,
                density: 0.0018,
                label: 'game-item'
            };

            let body = null;
            try {
                if (scaledVerts.length >= 3 && Math.abs(Vertices.area(scaledVerts)) > 16) {
                    body = Bodies.fromVertices(x, y, [scaledVerts], bodyOptions);
                }
            } catch (_) {
                body = null;
            }

            let centroidOffset = { x: centroid.x, y: centroid.y };
            if (!body) {
                body = Bodies.rectangle(x, y, drawW * 0.86, drawH * 0.86, bodyOptions);
                centroidOffset = { x: 0, y: 0 };
            }

            // Clamp inside horizontal walls so merged large items never clip outside
            const halfSpan = Math.max(drawW, drawH) * 0.5;
            const clampedX = Math.max(halfSpan + 6, Math.min(LOGICAL_W - halfSpan - 6, x));
            const clampedY = Math.min(LOGICAL_H - halfSpan - 6, y);
            Body.setPosition(body, { x: clampedX, y: clampedY });
            Body.setAngle(body, initialAngle);
            Body.setAngularVelocity(body, angularVel);

            body.gameLevel = level;
            body.drawW = drawW;
            body.drawH = drawH;
            body.centroidOffset = centroidOffset;
            body.approxRadius = Math.max(drawW, drawH) * 0.5;
            body.spawnedAt = performance.now();
            body.hasLanded = isMergedSpawn;
            body.popAnim = isMergedSpawn ? 0.55 : 0.92;

            return body;
        }

        function spawnMergeEffects(x, y, color, radius) {
            gameState.rings.push({
                x, y,
                r: radius * 0.35,
                maxR: radius * 1.9,
                alpha: 0.9,
                color
            });

            const count = 12;
            for (let i = 0; i < count; i++) {
                const ang = (Math.PI * 2 * i) / count + (Math.random() - 0.5) * 0.4;
                const spd = 1.6 + Math.random() * 3.4;
                gameState.particles.push({
                    x, y,
                    vx: Math.cos(ang) * spd,
                    vy: Math.sin(ang) * spd - 0.8,
                    size: 2.5 + Math.random() * 3,
                    alpha: 1,
                    color
                });
            }
        }

        function updateHUD() {
            const remaining = Math.max(0, gameState.totalToDrop - gameState.droppedCount);
            elHudDropProgress.textContent = `${remaining} / ${gameState.totalToDrop}`;
            elHudBestLevel.textContent = `Lv.${gameState.highestLevel}`;
            const bestItem = state.items[gameState.highestLevel - 1];
            if (bestItem) elHudBestThumb.src = bestItem.dataUrl;
        }

        function resizeCanvas() {
            const container = document.getElementById('arena-container');
            const rect = container.getBoundingClientRect();
            const dpr = Math.min(window.devicePixelRatio || 1, 2);

            // Fit LOGICAL_W x LOGICAL_H cleanly inside container
            const scale = Math.min(rect.width / LOGICAL_W, rect.height / LOGICAL_H);
            const cssW = Math.floor(LOGICAL_W * scale);
            const cssH = Math.floor(LOGICAL_H * scale);

            canvas.style.width = `${cssW}px`;
            canvas.style.height = `${cssH}px`;
            canvas.width = Math.round(LOGICAL_W * dpr);
            canvas.height = Math.round(LOGICAL_H * dpr);
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        }

        function setupPhysicsWorld() {
            if (engine) {
                Events.off(engine);
                Composite.clear(engine.world, false);
                Engine.clear(engine);
            }

            engine = Engine.create({
                gravity: { x: 0, y: 1.35 },
                positionIterations: 8,
                velocityIterations: 6
            });

            // Box Walls (Left, Right, Bottom + tall side guides above top so bounced items stay inside)
            const wallOpts = {
                isStatic: true,
                restitution: 0.42,
                friction: 0.36,
                label: 'wall'
            };

            const floor = Bodies.rectangle(
                LOGICAL_W / 2,
                LOGICAL_H + WALL_THICKNESS / 2 - 4,
                LOGICAL_W + WALL_THICKNESS * 2,
                WALL_THICKNESS,
                wallOpts
            );
            const leftWall = Bodies.rectangle(
                -WALL_THICKNESS / 2 + 4,
                LOGICAL_H / 2 - 120,
                WALL_THICKNESS,
                LOGICAL_H + 360,
                wallOpts
            );
            const rightWall = Bodies.rectangle(
                LOGICAL_W + WALL_THICKNESS / 2 - 4,
                LOGICAL_H / 2 - 120,
                WALL_THICKNESS,
                LOGICAL_H + 360,
                wallOpts
            );

            Composite.add(engine.world, [floor, leftWall, rightWall]);

            // Subtle magnetic attraction between nearby landed same-level items before each physics step
            Events.on(engine, 'beforeUpdate', () => {
                const now = performance.now();
                const bodies = Composite.allBodies(engine.world).filter(
                    b => b.label === 'game-item' && b.hasLanded && !gameState.mergingBodyIds.has(b.id)
                );

                for (let i = 0; i < bodies.length; i++) {
                    const a = bodies[i];
                    if (a.gameLevel >= state.levelCount) continue;
                    if (now - a.spawnedAt < 140) continue;

                    for (let j = i + 1; j < bodies.length; j++) {
                        const b = bodies[j];
                        if (a.gameLevel !== b.gameLevel) continue;
                        if (now - b.spawnedAt < 140) continue;

                        const dx = b.position.x - a.position.x;
                        const dy = b.position.y - a.position.y;
                        const distSq = dx * dx + dy * dy;
                        const attractRange = (a.approxRadius + b.approxRadius) * 1.24;

                        if (distSq > 4 && distSq < attractRange * attractRange) {
                            const dist = Math.sqrt(distSq);
                            const strength = 0.00045 * (1 - dist / attractRange) * a.mass;
                            const fx = (dx / dist) * strength;
                            const fy = (dy / dist) * strength;
                            Body.applyForce(a, a.position, { x: fx, y: fy });
                            Body.applyForce(b, b.position, { x: -fx, y: -fy });
                        }
                    }
                }
            });

            // Trigger magnetic merge when two same-level items touch (after landing in the box)
            const handleCollision = (event) => {
                if (gameState.phase === 'FINISHED') return;
                for (const pair of event.pairs) {
                    const a = pair.bodyA.parent || pair.bodyA;
                    const b = pair.bodyB.parent || pair.bodyB;

                    // Mark item as landed once it hits the floor/wall
                    if (a.label === 'game-item' && b.label === 'wall') {
                        a.hasLanded = true;
                        continue;
                    }
                    if (b.label === 'game-item' && a.label === 'wall') {
                        b.hasLanded = true;
                        continue;
                    }

                    if (a.label !== 'game-item' || b.label !== 'game-item') continue;

                    // Prevent two falling items from merging in mid-air before reaching the box/pile
                    if (!a.hasLanded && !b.hasLanded) continue;

                    // If one has already landed in the pile, the incoming item has now landed too
                    a.hasLanded = true;
                    b.hasLanded = true;

                    if (a.gameLevel !== b.gameLevel) continue;
                    if (a.gameLevel >= state.levelCount) continue;
                    if (gameState.mergingBodyIds.has(a.id) || gameState.mergingBodyIds.has(b.id)) continue;

                    // Start smooth magnetic pull-together merge
                    gameState.mergingBodyIds.add(a.id);
                    gameState.mergingBodyIds.add(b.id);
                    a.isSensor = true;
                    b.isSensor = true;
                    Body.setStatic(a, true);
                    Body.setStatic(b, true);

                    gameState.mergingPairs.push({
                        a,
                        b,
                        startA: { x: a.position.x, y: a.position.y },
                        startB: { x: b.position.x, y: b.position.y },
                        level: a.gameLevel,
                        progress: 0,
                        duration: 105
                    });
                }
            };

            Events.on(engine, 'collisionStart', handleCollision);
            Events.on(engine, 'collisionActive', handleCollision);
        }

        function dropOneItem() {
            // Exact same top-center position, completely natural random angle & gentle random spin
            const randomAngle = Math.random() * Math.PI * 2;
            const randomSpin = (Math.random() - 0.5) * 0.16;
            const body = createItemBody(1, DROPPER_X, DROPPER_Y, randomAngle, randomSpin, false);

            // Slight natural initial downward velocity
            Body.setVelocity(body, { x: 0, y: 1.4 });
            Composite.add(engine.world, body);

            gameState.droppedCount++;
            gameState.dropperRecoil = 1;
            playDropSound();
            updateHUD();

            if (gameState.droppedCount >= gameState.totalToDrop) {
                gameState.phase = 'SETTLING';
                gameState.settleRemainingMs = SETTLE_DURATION_MS;
                elSettlePill.classList.remove('hidden');
            }
        }

        function updateMergingPairs(dtMs) {
            for (let i = gameState.mergingPairs.length - 1; i >= 0; i--) {
                const pair = gameState.mergingPairs[i];
                pair.progress += dtMs / pair.duration;
                const t = Math.min(1, pair.progress);
                // Ease-in-cubic for magnetic snap feel
                const ease = t * t * t;

                const midX = (pair.startA.x + pair.startB.x) * 0.5;
                const midY = (pair.startA.y + pair.startB.y) * 0.5;

                Body.setPosition(pair.a, {
                    x: pair.startA.x + (midX - pair.startA.x) * ease,
                    y: pair.startA.y + (midY - pair.startA.y) * ease
                });
                Body.setPosition(pair.b, {
                    x: pair.startB.x + (midX - pair.startB.x) * ease,
                    y: pair.startB.y + (midY - pair.startB.y) * ease
                });

                if (t >= 1) {
                    Composite.remove(engine.world, pair.a);
                    Composite.remove(engine.world, pair.b);
                    gameState.mergingBodyIds.delete(pair.a.id);
                    gameState.mergingBodyIds.delete(pair.b.id);
                    gameState.mergingPairs.splice(i, 1);

                    const nextLevel = pair.level + 1;
                    const newAngle = Math.random() * Math.PI * 2;
                    const newSpin = (Math.random() - 0.5) * 0.15;
                    const mergedBody = createItemBody(nextLevel, midX, midY, newAngle, newSpin, true);

                    // Natural small upward pop impulse upon merging
                    Body.setVelocity(mergedBody, {
                        x: (Math.random() - 0.5) * 1.8,
                        y: -2.4
                    });
                    Composite.add(engine.world, mergedBody);

                    if (nextLevel > gameState.highestLevel) {
                        gameState.highestLevel = nextLevel;
                        updateHUD();
                    }

                    const nextDef = state.items[nextLevel - 1];
                    spawnMergeEffects(midX, midY, nextDef.color || '#FF7A00', mergedBody.approxRadius);
                    playMergeSound(nextLevel);
                }
            }
        }

        function finishGame() {
            gameState.phase = 'FINISHED';
            elSettlePill.classList.add('hidden');

            // Tally remaining items in box
            const counts = {};
            const bodies = Composite.allBodies(engine.world);
            for (const b of bodies) {
                if (b.label === 'game-item') {
                    counts[b.gameLevel] = (counts[b.gameLevel] || 0) + 1;
                    if (b.gameLevel > gameState.highestLevel) {
                        gameState.highestLevel = b.gameLevel;
                    }
                }
            }
            updateHUD();

            const bestDef = state.items[gameState.highestLevel - 1];
            elResultTitle.textContent = `Item ${gameState.highestLevel}`;
            elResultBestImg.src = bestDef.dataUrl;

            // Render remaining breakdown pills (sorted highest level first)
            elResultBreakdown.innerHTML = '';
            const levelsPresent = Object.keys(counts).map(Number).sort((a, b) => b - a);
            for (const lv of levelsPresent) {
                const def = state.items[lv - 1];
                const pill = document.createElement('div');
                pill.className = 'flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white/[0.06] border border-white/10';
                pill.innerHTML = `
                    <img src="${def.dataUrl}" alt="" class="w-4 h-4 object-contain">
                    <span class="font-mono text-xs font-bold text-slate-200">×${counts[lv]}</span>
                `;
                elResultBreakdown.appendChild(pill);
            }

            elResultOverlay.classList.remove('hidden');
            playTone(520, 0.22, 'triangle', 0.12);
        }

        function renderScene() {
            ctx.clearRect(0, 0, LOGICAL_W, LOGICAL_H);

            // Subtle inner box walls highlight
            ctx.save();
            ctx.strokeStyle = 'rgba(255, 255, 255, 0.08)';
            ctx.lineWidth = 2;
            ctx.beginPath();
            ctx.moveTo(4, 0);
            ctx.lineTo(4, LOGICAL_H - 4);
            ctx.lineTo(LOGICAL_W - 4, LOGICAL_H - 4);
            ctx.lineTo(LOGICAL_W - 4, 0);
            ctx.stroke();

            // Subtle vertical center guide beam while dropping
            if (gameState.phase === 'DROPPING') {
                const beamGrad = ctx.createLinearGradient(DROPPER_X, DROPPER_Y, DROPPER_X, LOGICAL_H * 0.55);
                beamGrad.addColorStop(0, 'rgba(255, 122, 0, 0.22)');
                beamGrad.addColorStop(1, 'rgba(255, 122, 0, 0)');
                ctx.strokeStyle = beamGrad;
                ctx.lineWidth = 1.5;
                ctx.setLineDash([4, 6]);
                ctx.beginPath();
                ctx.moveTo(DROPPER_X, DROPPER_Y + 12);
                ctx.lineTo(DROPPER_X, LOGICAL_H * 0.55);
                ctx.stroke();
                ctx.setLineDash([]);
            }
            ctx.restore();

            // Top-Center Dropper Gate
            ctx.save();
            const recoilOffset = gameState.dropperRecoil * 4;
            const gateW = 54;
            const gateH = 14;
            ctx.fillStyle = 'rgba(20, 24, 38, 0.95)';
            ctx.strokeStyle = gameState.phase === 'DROPPING' ? 'rgba(255, 122, 0, 0.85)' : 'rgba(255, 255, 255, 0.16)';
            ctx.lineWidth = 1.5;
            ctx.beginPath();
            ctx.roundRect(DROPPER_X - gateW / 2, 4 + recoilOffset, gateW, gateH, [0, 0, 8, 8]);
            ctx.fill();
            ctx.stroke();

            // Glowing indicator dot on dropper
            ctx.beginPath();
            ctx.arc(DROPPER_X, 11 + recoilOffset, 3, 0, Math.PI * 2);
            ctx.fillStyle = gameState.phase === 'DROPPING' ? '#FF7A00' : '#475569';
            ctx.fill();
            ctx.restore();

            // Draw magnetic tether lines for active merging pairs
            for (const pair of gameState.mergingPairs) {
                ctx.save();
                ctx.strokeStyle = 'rgba(255, 140, 0, 0.75)';
                ctx.lineWidth = 3 * (1 - pair.progress * 0.5);
                ctx.beginPath();
                ctx.moveTo(pair.a.position.x, pair.a.position.y);
                ctx.lineTo(pair.b.position.x, pair.b.position.y);
                ctx.stroke();
                ctx.restore();
            }

            // Draw all Physics Items (exact centroid-aligned transparent PNGs)
            const bodies = Composite.allBodies(engine.world);
            for (const body of bodies) {
                if (body.label !== 'game-item') continue;
                const itemDef = state.items[body.gameLevel - 1];
                if (!itemDef || !itemDef.img) continue;

                if (body.popAnim < 1) {
                    body.popAnim = Math.min(1, body.popAnim + 0.08);
                }
                const scaleAnim = body.popAnim < 1
                    ? 0.55 + Math.sin(body.popAnim * Math.PI * 0.65) * 0.5
                    : 1;

                ctx.save();
                ctx.translate(body.position.x, body.position.y);
                ctx.rotate(body.angle);
                ctx.scale(scaleAnim, scaleAnim);

                const drawX = -body.centroidOffset.x - body.drawW / 2;
                const drawY = -body.centroidOffset.y - body.drawH / 2;

                ctx.drawImage(itemDef.img, drawX, drawY, body.drawW, body.drawH);
                ctx.restore();
            }

            // Draw Merge Rings
            for (let i = gameState.rings.length - 1; i >= 0; i--) {
                const ring = gameState.rings[i];
                ring.r += (ring.maxR - ring.r) * 0.22;
                ring.alpha -= 0.055;
                if (ring.alpha <= 0) {
                    gameState.rings.splice(i, 1);
                    continue;
                }
                ctx.save();
                ctx.beginPath();
                ctx.arc(ring.x, ring.y, ring.r, 0, Math.PI * 2);
                ctx.strokeStyle = ring.color;
                ctx.globalAlpha = ring.alpha;
                ctx.lineWidth = 3;
                ctx.stroke();
                ctx.restore();
            }

            // Draw Merge Spark Particles
            for (let i = gameState.particles.length - 1; i >= 0; i--) {
                const p = gameState.particles[i];
                p.x += p.vx;
                p.y += p.vy;
                p.vy += 0.12;
                p.alpha -= 0.036;
                if (p.alpha <= 0) {
                    gameState.particles.splice(i, 1);
                    continue;
                }
                ctx.save();
                ctx.globalAlpha = p.alpha;
                ctx.fillStyle = p.color;
                ctx.beginPath();
                ctx.arc(p.x, p.y, p.size, 0, Math.PI * 2);
                ctx.fill();
                ctx.restore();
            }
        }

        function gameLoop(timestamp) {
            rafId = requestAnimationFrame(gameLoop);
            if (!lastFrameTime) lastFrameTime = timestamp;
            const rawDt = Math.min(33.33, Math.max(1, timestamp - lastFrameTime));
            lastFrameTime = timestamp;

            if (gameState.dropperRecoil > 0) {
                gameState.dropperRecoil = Math.max(0, gameState.dropperRecoil - rawDt * 0.008);
            }

            const steps = state.speedMultiplier;
            const simDt = rawDt * steps;

            // Step physics cleanly
            for (let s = 0; s < steps; s++) {
                Engine.update(engine, rawDt);
            }

            // Advance active merges
            updateMergingPairs(simDt);

            // Handle Dropping Phase (ensure dropper zone is clear of still-falling items)
            if (gameState.phase === 'DROPPING') {
                gameState.dropTimerMs += simDt;
                if (gameState.dropTimerMs >= gameState.dropIntervalMs && gameState.droppedCount < gameState.totalToDrop) {
                    const hasFallingNearDropper = Composite.allBodies(engine.world).some(
                        b => b.label === 'game-item' && !b.hasLanded && b.position.y < DROPPER_Y + 95
                    );
                    if (!hasFallingNearDropper) {
                        gameState.dropTimerMs = 0;
                        dropOneItem();
                    }
                }
            }
            // Handle 5-second Settle Phase (real-time 5.0s countdown)
            else if (gameState.phase === 'SETTLING') {
                gameState.settleRemainingMs -= rawDt;
                const clamped = Math.max(0, gameState.settleRemainingMs);
                elSettleText.textContent = `${(clamped / 1000).toFixed(1)}s`;
                if (clamped <= 0 && gameState.mergingPairs.length === 0) {
                    finishGame();
                }
            }

            renderScene();
        }

        function startGame() {
            // Sync input value in case user typed without blurring
            let v = parseInt(elDropInput.value, 10);
            if (!isNaN(v)) state.dropCount = Math.max(2, Math.min(512, v));

            elSetupView.classList.add('hidden');
            elGameView.classList.remove('hidden');
            elResultOverlay.classList.add('hidden');
            elSettlePill.classList.add('hidden');

            elHudItem1Thumb.src = state.items[0].dataUrl;

            // Comfortable drop rhythm so each item falls cleanly into the box before the next drops
            let interval = 550;
            if (state.dropCount >= 128) interval = 280;
            else if (state.dropCount >= 64) interval = 330;
            else if (state.dropCount >= 32) interval = 400;
            else if (state.dropCount >= 16) interval = 480;

            gameState = {
                phase: 'DROPPING',
                droppedCount: 0,
                totalToDrop: state.dropCount,
                dropTimerMs: interval * 0.65, // Drop first item quickly
                dropIntervalMs: interval,
                settleRemainingMs: SETTLE_DURATION_MS,
                highestLevel: 1,
                dropperRecoil: 0,
                mergingBodyIds: new Set(),
                mergingPairs: [],
                particles: [],
                rings: [],
            };

            resizeCanvas();
            setupPhysicsWorld();
            updateHUD();

            if (rafId) cancelAnimationFrame(rafId);
            lastFrameTime = 0;
            rafId = requestAnimationFrame(gameLoop);
        }

        function openSetup() {
            if (rafId) {
                cancelAnimationFrame(rafId);
                rafId = null;
            }
            elGameView.classList.add('hidden');
            elSetupView.classList.remove('hidden');
            renderSetupUI();
        }

        // =====================================================================
        // 6. EVENT BINDINGS & BOOTSTRAP
        // =====================================================================
        document.getElementById('btn-start-top').addEventListener('click', startGame);
        document.getElementById('btn-start-main').addEventListener('click', startGame);
        document.getElementById('btn-open-setup').addEventListener('click', openSetup);
        document.getElementById('btn-result-setup').addEventListener('click', openSetup);
        document.getElementById('btn-restart-game').addEventListener('click', startGame);
        document.getElementById('btn-result-replay').addEventListener('click', startGame);

        const btnSpeed = document.getElementById('btn-speed-toggle');
        btnSpeed.addEventListener('click', () => {
            state.speedMultiplier = state.speedMultiplier === 1 ? 2 : 1;
            btnSpeed.textContent = `${state.speedMultiplier}x`;
            btnSpeed.classList.toggle('text-[#FF7A00]', state.speedMultiplier === 2);
        });

        const btnSound = document.getElementById('btn-sound-toggle');
        btnSound.addEventListener('click', () => {
            state.soundEnabled = !state.soundEnabled;
            btnSound.innerHTML = state.soundEnabled
                ? '<i class="fa-solid fa-volume-high"></i>'
                : '<i class="fa-solid fa-volume-xmark text-slate-500"></i>';
        });

        window.addEventListener('resize', () => {
            if (!elGameView.classList.contains('hidden')) {
                resizeCanvas();
            }
        });

        // Initialize default transparent polygon sprites for all 10 levels
        (async function init() {
            const promises = [];
            for (let i = 0; i < MAX_SUPPORTED_LEVELS; i++) {
                promises.push(generateDefaultSprite(i));
            }
            state.items = await Promise.all(promises);
            renderSetupUI();
        })();
    })();
    </script>
</body>
</html>
