(function () {
    'use strict';

    const BOOT = window.__FITNESS_BOOTSTRAP__ || {};
    const API_BASE = BOOT.apiBase || '/fitness/api';
    const CSRF = BOOT.csrfToken || document.querySelector('meta[name="csrf-token"]')?.content || '';

    const state = {
        activeTab: 'dashboard',
        todayVn: BOOT.todayVn,
        todayData: BOOT.initialDay,
        historyDate: BOOT.todayVn,
        historyData: BOOT.initialDay,
        calendarMonth: (BOOT.todayVn || '').slice(0, 7),
        calendarDays: {},
        weightRange: 'all',
        weightPage: 1,
        weightPayload: null,
        weightChart: null,
        modalTargetDate: BOOT.todayVn,
        modalMealType: 'breakfast',
        modalMealMode: 'library',
        selectedFood: null,
        cachedFoods: [],
    };

    // ================= HELPERS =================
    function getLocalDateString() {
        const now = new Date();
        const y = now.getFullYear();
        const m = String(now.getMonth() + 1).padStart(2, '0');
        const d = String(now.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function fmtNum(val, decimals = 0) {
        const n = Number(val || 0);
        return n.toLocaleString('vi-VN', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals,
        });
    }

    function showToast(message, type = 'success') {
        const container = document.getElementById('toast-container');
        if (!container) return;
        const colors = {
            success: 'bg-emerald-600 text-white',
            error: 'bg-rose-600 text-white',
            info: 'bg-indigo-600 text-white',
            warning: 'bg-amber-500 text-white',
        };
        const icon = {
            success: 'fa-circle-check',
            error: 'fa-circle-exclamation',
            info: 'fa-circle-info',
            warning: 'fa-triangle-exclamation',
        }[type] || 'fa-circle-info';

        const el = document.createElement('div');
        el.className = `pointer-events-auto flex items-center gap-2.5 px-4 py-3 rounded-2xl shadow-lg text-xs sm:text-sm font-bold ${colors[type] || colors.info} transition-all duration-300`;
        el.innerHTML = `<i class="fa-solid ${icon}"></i><span class="leading-snug">${escapeHtml(message)}</span>`;
        container.appendChild(el);
        setTimeout(() => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(-8px)';
            setTimeout(() => el.remove(), 300);
        }, 3800);
    }

    async function apiFetch(path, options = {}) {
        const method = (options.method || 'GET').toUpperCase();
        const headers = {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            ...(options.headers || {}),
        };
        if (method !== 'GET') {
            headers['X-CSRF-TOKEN'] = CSRF;
            if (options.body && !(options.body instanceof FormData)) {
                headers['Content-Type'] = 'application/json';
            }
        }

        const res = await fetch(`${API_BASE}${path}`, {
            method,
            headers,
            body: options.body && !(options.body instanceof FormData)
                ? JSON.stringify(options.body)
                : options.body,
        });

        let payload = {};
        try {
            payload = await res.json();
        } catch (_) {
            payload = { message: 'Lỗi phản hồi từ máy chủ.' };
        }

        if (!res.ok) {
            let msg = payload.message || 'Đã xảy ra lỗi.';
            if (payload.errors) {
                const firstKey = Object.keys(payload.errors)[0];
                if (firstKey && payload.errors[firstKey]?.[0]) {
                    msg = payload.errors[firstKey][0];
                }
            }
            showToast(msg, 'error');
            throw new Error(msg);
        }

        return payload;
    }

    // ================= NAVIGATION & THEME =================
    function switchTab(tabName) {
        state.activeTab = tabName;
        document.querySelectorAll('.tab-panel').forEach(p => {
            p.classList.toggle('active', p.id === `tab-${tabName}`);
        });

        document.querySelectorAll('.nav-tab-btn').forEach(btn => {
            const active = btn.dataset.tab === tabName;
            btn.className = active
                ? 'nav-tab-btn px-3.5 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 bg-white dark:bg-slate-900 text-orange-600 dark:text-orange-400 shadow-sm'
                : 'nav-tab-btn px-3.5 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white';
        });

        document.querySelectorAll('.nav-tab-mobile').forEach(btn => {
            const active = btn.dataset.tab === tabName;
            btn.className = active
                ? 'nav-tab-mobile flex flex-col items-center py-1 rounded-xl text-[10px] font-bold text-orange-600 dark:text-orange-400 bg-orange-50 dark:bg-orange-950/40'
                : 'nav-tab-mobile flex flex-col items-center py-1 rounded-xl text-[10px] font-bold text-slate-500 dark:text-slate-400';
        });

        if (tabName === 'weight') {
            loadWeightTab();
        } else if (tabName === 'history') {
            loadCalendarMonth(state.calendarMonth);
            loadHistoryDay(state.historyDate);
        } else if (tabName === 'foods') {
            loadFoodLibrary();
        } else if (tabName === 'settings') {
            populateProfileForm(state.todayData?.profile);
        }
    }

    function toggleTheme() {
        const html = document.documentElement;
        const isDark = html.classList.toggle('dark');
        localStorage.setItem('fitness_theme', isDark ? 'dark' : 'light');
        if (state.weightPayload) {
            renderWeightChart(state.weightPayload.projection);
        }
    }

    // ================= RENDER DASHBOARD =================
    function renderDashboard(day) {
        if (!day) return;
        state.todayData = day;
        if (day.today_vn) {
            state.todayVn = day.today_vn;
            const hdr = document.getElementById('header-today-label');
            if (hdr) hdr.textContent = `Hôm nay: ${day.today_vn}`;
        }

        document.getElementById('dash-ref-weight').textContent = fmtNum(day.reference_weight_kg, 1);
        document.getElementById('dash-bmr').textContent = fmtNum(day.bmr, 0);
        document.getElementById('dash-tdee').textContent = `${fmtNum(day.tdee, 0)} kcal`;
        document.getElementById('dash-intake').textContent = `${fmtNum(day.total_intake, 0)} kcal`;
        document.getElementById('dash-target').textContent = `${fmtNum(day.target_intake, 0)} kcal`;
        document.getElementById('dash-deficit-goal-label').textContent = `TDEE ${day.deficit_goal >= 0 ? '-' : '+'} ${Math.abs(day.deficit_goal)} kcal`;

        const remEl = document.getElementById('dash-remaining');
        remEl.textContent = fmtNum(day.remaining_kcal, 0);
        remEl.className = day.remaining_kcal < 0
            ? 'font-mono text-2xl sm:text-3xl font-extrabold text-rose-600 dark:text-rose-400'
            : 'font-mono text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white';

        // Ring progress
        const circle = document.getElementById('dash-ring-circle');
        const circumference = 2 * Math.PI * 68;
        const pct = day.target_intake > 0 ? Math.min(1.15, day.total_intake / day.target_intake) : 0;
        const offset = circumference * (1 - Math.min(1, pct));
        circle.style.strokeDasharray = circumference;
        circle.style.strokeDashoffset = offset;
        circle.classList.remove('stroke-orange-500', 'stroke-emerald-500', 'stroke-rose-500');
        if (day.total_intake > day.tdee) {
            circle.classList.add('stroke-rose-500');
        } else if (day.total_intake > 0 && day.total_intake <= day.target_intake + 50) {
            circle.classList.add('stroke-emerald-500');
        } else {
            circle.classList.add('stroke-orange-500');
        }

        // Actual deficit/surplus
        const actEl = document.getElementById('dash-actual-deficit');
        const actSub = document.getElementById('dash-actual-deficit-sub');
        if (day.actual_deficit >= 0) {
            actEl.textContent = `-${fmtNum(day.actual_deficit, 0)} kcal`;
            actEl.className = 'font-mono text-xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-0.5';
            actSub.textContent = 'Đang thâm hụt so với TDEE';
        } else {
            actEl.textContent = `+${fmtNum(Math.abs(day.actual_deficit), 0)} kcal`;
            actEl.className = 'font-mono text-xl font-extrabold text-rose-600 dark:text-rose-400 mt-0.5';
            actSub.textContent = 'Đang thặng dư vượt TDEE';
        }

        // Low calorie warning
        const warnBox = document.getElementById('dash-low-kcal-warning');
        const warnText = document.getElementById('dash-low-kcal-text');
        if (day.is_low_target_warning) {
            warnBox.classList.remove('hidden');
            warnText.innerHTML = `<strong>Lưu ý sức khỏe:</strong> Mục tiêu nạp hôm nay (${fmtNum(day.target_intake, 0)} kcal) đang thấp hơn mức sàn khuyến nghị an toàn (${fmtNum(day.safe_floor_kcal, 0)} kcal). Hãy cân nhắc giảm mức thâm hụt hoặc tăng vận động nhẹ.`;
        } else if (day.is_low_intake_warning) {
            warnBox.classList.remove('hidden');
            warnText.innerHTML = `<strong>Nhắc nhẹ:</strong> Tổng năng lượng đã nạp (${fmtNum(day.total_intake, 0)} kcal) hiện thấp hơn mức sàn ${fmtNum(day.safe_floor_kcal, 0)} kcal. Đừng quên bổ sung đủ đạm và dinh dưỡng cho các bữa còn lại!`;
        } else {
            warnBox.classList.add('hidden');
        }

        // Goal Roadmap Pill
        if (day.goal_plan) {
            const gp = day.goal_plan;
            const mainEl = document.getElementById('dash-roadmap-main');
            const subEl = document.getElementById('dash-roadmap-sub');
            if (gp.goal_type === 'maintain') {
                mainEl.textContent = `Chế độ giữ cân (${fmtNum(gp.target_weight_kg, 1)} kg)`;
                subEl.textContent = `BMI hiện tại: ${gp.bmi_current}`;
            } else {
                const verb = gp.goal_type === 'lose' ? 'Giảm' : 'Tăng';
                mainEl.textContent = `${verb} ${fmtNum(gp.weight_to_go_kg, 1)} kg (tốc độ ${fmtNum(gp.weekly_goal_kg, 2)} kg/tuần)`;
                subEl.textContent = `• Dự kiến đạt sau ~${gp.estimated_days} ngày (${gp.estimated_target_date})`;
            }
        }

        // Macros
        const m = day.macros;
        const setMacro = (key, cur, target) => {
            document.getElementById(`dash-macro-${key}-text`).textContent = `${fmtNum(cur, 1)} / ${fmtNum(target, 0)}g`;
            const w = target > 0 ? Math.min(100, (cur / target) * 100) : 0;
            document.getElementById(`dash-macro-${key}-bar`).style.width = `${w}%`;
        };
        setMacro('p', m.protein, m.targets.protein_g);
        setMacro('c', m.carb, m.targets.carb_g);
        setMacro('f', m.fat, m.targets.fat_g);

        // Activity
        document.getElementById('dash-steps-input').value = day.steps;
        document.getElementById('dash-walking-kcal').textContent = `+${fmtNum(day.walking_kcal, 0)} kcal`;
        document.getElementById('dash-sedentary-kcal').textContent = `${fmtNum(day.sedentary_kcal, 0)} kcal`;
        document.getElementById('dash-activity-bonus').textContent = `+${fmtNum(day.walking_kcal + day.workouts_kcal, 0)} kcal`;

        renderWorkoutList('dash-workouts-list', day.workouts, day.date);
        renderMealsGrid('dash-meals-container', day.meals_by_type, day.date);
    }

    function renderWorkoutList(containerId, workouts, dateStr) {
        const box = document.getElementById(containerId);
        if (!box) return;
        if (!workouts || workouts.length === 0) {
            box.innerHTML = `<div class="text-xs text-slate-400 italic py-2 text-center bg-slate-50 dark:bg-slate-800/40 rounded-xl">Chưa có bài tập nào cho ngày này.</div>`;
            return;
        }
        box.innerHTML = workouts.map(w => `
            <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-100 dark:border-slate-700/50 text-xs">
                <div class="min-w-0">
                    <div class="font-bold text-slate-800 dark:text-slate-200 truncate">${escapeHtml(w.name)}</div>
                    <div class="text-[11px] text-slate-400">${w.duration_min} phút${w.met_value ? ` &bull; MET ${w.met_value}` : ' &bull; Nhập tay'}</div>
                </div>
                <div class="flex items-center gap-2 flex-shrink-0">
                    <span class="font-mono font-bold text-indigo-600 dark:text-indigo-400">+${fmtNum(w.kcal_burned, 0)} kcal</span>
                    <button type="button" onclick="window.FitnessApp.deleteWorkout(${w.id}, '${dateStr}')" class="text-slate-400 hover:text-rose-500 p-1" title="Xóa bài tập">
                        <i class="fa-solid fa-trash-can"></i>
                    </button>
                </div>
            </div>
        `).join('');
    }

    function renderMealsGrid(containerId, mealsByType, dateStr) {
        const container = document.getElementById(containerId);
        if (!container) return;
        const icons = {
            breakfast: { icon: 'fa-mug-saucer', color: 'text-amber-500' },
            lunch: { icon: 'fa-bowl-rice', color: 'text-orange-500' },
            dinner: { icon: 'fa-utensils', color: 'text-indigo-500' },
            snack: { icon: 'fa-apple-whole', color: 'text-emerald-500' },
        };

        container.innerHTML = Object.values(mealsByType).map(group => {
            const ic = icons[group.key] || icons.breakfast;
            const itemsHtml = group.items.length === 0
                ? `<div class="text-xs text-slate-400 italic py-4 text-center">Chưa ghi nhận món ăn cho bữa ${group.label.toLowerCase()}.</div>`
                : group.items.map(item => `
                    <div class="flex items-center justify-between gap-2 py-2.5 border-b last:border-b-0 border-slate-100 dark:border-slate-800/80">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5">
                                <span class="text-sm font-bold text-slate-800 dark:text-slate-100 truncate">${escapeHtml(item.food_name)}</span>
                                ${item.is_one_time ? `<span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-amber-100 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 flex-shrink-0">1 lần</span>` : ''}
                            </div>
                            <div class="text-[11px] text-slate-400 mt-0.5">
                                ${item.grams ? `${fmtNum(item.grams, 0)}g &bull; ` : ''}P:${fmtNum(item.protein, 1)}g &bull; C:${fmtNum(item.carb, 1)}g &bull; F:${fmtNum(item.fat, 1)}g
                            </div>
                        </div>
                        <div class="flex items-center gap-2 flex-shrink-0">
                            <span class="font-mono text-sm font-extrabold text-orange-600 dark:text-orange-400">${fmtNum(item.kcal, 0)}</span>
                            <button type="button" onclick="window.FitnessApp.quickEditMeal(${item.id}, ${item.grams ?? 'null'}, ${item.kcal}, '${dateStr}')" class="text-slate-400 hover:text-indigo-500 p-1" title="Chỉnh sửa nhanh">
                                <i class="fa-solid fa-pen text-xs"></i>
                            </button>
                            <button type="button" onclick="window.FitnessApp.deleteMeal(${item.id}, '${dateStr}')" class="text-slate-400 hover:text-rose-500 p-1" title="Xóa món">
                                <i class="fa-solid fa-trash-can text-xs"></i>
                            </button>
                        </div>
                    </div>
                `).join('');

            return `
                <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-5 shadow-sm flex flex-col">
                    <div class="flex items-center justify-between pb-3 mb-2 border-b border-slate-100 dark:border-slate-800">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid ${ic.icon} ${ic.color}"></i>
                            <h3 class="text-sm font-extrabold">Bữa ${group.label}</h3>
                            <span class="text-xs font-mono font-bold text-slate-500 dark:text-slate-400">(${fmtNum(group.total_kcal, 0)} kcal)</span>
                        </div>
                        <button type="button" onclick="window.FitnessApp.openAddMealModal('${group.key}', '${dateStr}')" class="px-2.5 py-1 rounded-lg bg-orange-50 dark:bg-orange-950/50 text-orange-600 dark:text-orange-400 hover:bg-orange-100 text-xs font-bold transition">
                            + Thêm
                        </button>
                    </div>
                    <div class="flex-1">${itemsHtml}</div>
                </div>
            `;
        }).join('');
    }

    // ================= MODALS =================
    function openModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.remove('hidden');
        el.classList.add('flex');
    }

    function closeModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.add('hidden');
        el.classList.remove('flex');
    }

    function setMealTypeUI(mealType) {
        state.modalMealType = mealType;
        document.querySelectorAll('.meal-type-pill').forEach(btn => {
            const active = btn.dataset.mealType === mealType;
            btn.className = active
                ? 'meal-type-pill py-2 rounded-xl border border-orange-500 bg-orange-500 text-white text-xs font-bold transition'
                : 'meal-type-pill py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs font-bold transition';
        });
    }

    function setMealModeUI(mode) {
        state.modalMealMode = mode;
        document.querySelectorAll('.meal-mode-btn').forEach(btn => {
            const active = btn.dataset.mealMode === mode;
            btn.className = active
                ? 'meal-mode-btn py-2 rounded-lg text-xs font-bold transition bg-white dark:bg-slate-900 text-orange-600 dark:text-orange-400 shadow-sm'
                : 'meal-mode-btn py-2 rounded-lg text-xs font-bold transition text-slate-500 dark:text-slate-400';
        });
        document.getElementById('meal-mode-library').classList.toggle('hidden', mode !== 'library');
        document.getElementById('form-meal-reusable').classList.toggle('hidden', mode !== 'create_reusable');
        document.getElementById('form-meal-onetime').classList.toggle('hidden', mode !== 'one_time');
    }

    async function openAddMealModal(mealType = 'breakfast', dateStr = null) {
        state.modalTargetDate = dateStr || state.todayVn;
        state.selectedFood = null;
        document.getElementById('meal-modal-subtitle').textContent = `Ngày ${state.modalTargetDate}`;
        document.getElementById('modal-selected-food-box').classList.add('hidden');
        document.getElementById('modal-food-search').value = '';
        document.getElementById('form-meal-reusable').reset();
        document.getElementById('form-meal-onetime').reset();

        setMealTypeUI(mealType);
        setMealModeUI('library');
        openModal('modal-add-meal');
        await searchModalFoods('');
    }

    async function searchModalFoods(q) {
        const res = await apiFetch(`/foods?q=${encodeURIComponent(q || '')}`);
        state.cachedFoods = res.foods || [];
        const box = document.getElementById('modal-food-results');
        if (state.cachedFoods.length === 0) {
            box.innerHTML = `<div class="text-xs text-slate-400 text-center py-5">Không tìm thấy món phù hợp. Bạn có thể chuyển sang tab <strong>"Lưu món mới"</strong> hoặc <strong>"Ăn 1 lần"</strong>.</div>`;
            return;
        }
        box.innerHTML = state.cachedFoods.slice(0, 30).map(f => `
            <button type="button" onclick="window.FitnessApp.selectFoodForMeal(${f.id})"
                class="w-full text-left px-3 py-2.5 rounded-xl border border-slate-100 dark:border-slate-800 hover:border-orange-400 hover:bg-orange-50/50 dark:hover:bg-slate-800 flex items-center justify-between gap-2 transition">
                <div class="min-w-0">
                    <div class="text-xs sm:text-sm font-bold truncate">${escapeHtml(f.name)} ${f.is_custom ? '<span class="text-[10px] text-indigo-500 font-semibold">(Của tôi)</span>' : ''}</div>
                    <div class="text-[11px] text-slate-400">${escapeHtml(f.category)} &bull; P:${f.protein_per_100g}g C:${f.carb_per_100g}g F:${f.fat_per_100g}g / 100g</div>
                </div>
                <span class="font-mono text-xs font-extrabold text-orange-600 dark:text-orange-400 flex-shrink-0">${fmtNum(f.kcal_per_100g, 0)} kcal</span>
            </button>
        `).join('');
    }

    function selectFoodForMeal(foodId) {
        const food = state.cachedFoods.find(f => f.id === foodId);
        if (!food) return;
        state.selectedFood = food;
        document.getElementById('sel-food-name').textContent = food.name;
        document.getElementById('sel-food-per100').textContent = `${food.kcal_per_100g} kcal / 100g (P:${food.protein_per_100g}g, C:${food.carb_per_100g}g, F:${food.fat_per_100g}g)`;
        document.getElementById('sel-food-grams').value = 100;
        document.getElementById('modal-selected-food-box').classList.remove('hidden');
        updateSelectedFoodPreview();
    }

    function updateSelectedFoodPreview() {
        const f = state.selectedFood;
        if (!f) return;
        const grams = Math.max(0, Number(document.getElementById('sel-food-grams').value || 0));
        const ratio = grams / 100;
        document.getElementById('prev-kcal').textContent = fmtNum(f.kcal_per_100g * ratio, 0);
        document.getElementById('prev-p').textContent = `${fmtNum(f.protein_per_100g * ratio, 1)}g`;
        document.getElementById('prev-c').textContent = `${fmtNum(f.carb_per_100g * ratio, 1)}g`;
        document.getElementById('prev-f').textContent = `${fmtNum(f.fat_per_100g * ratio, 1)}g`;
    }

    async function afterDayMutated(day, dateStr) {
        if (dateStr === state.todayVn) {
            renderDashboard(day);
        }
        if (dateStr === state.historyDate) {
            renderHistoryDay(day);
        }
        if (state.activeTab === 'history') {
            loadCalendarMonth(state.calendarMonth);
        }
    }

    async function submitLibraryMeal() {
        if (!state.selectedFood) return;
        const grams = Number(document.getElementById('sel-food-grams').value || 0);
        if (grams <= 0) {
            showToast('Vui lòng nhập số gram lớn hơn 0.', 'warning');
            return;
        }
        const res = await apiFetch('/meals', {
            method: 'POST',
            body: {
                log_date: state.modalTargetDate,
                meal_type: state.modalMealType,
                mode: 'library',
                food_id: state.selectedFood.id,
                grams,
            },
        });
        showToast(res.message, 'success');
        closeModal('modal-add-meal');
        await afterDayMutated(res.day, state.modalTargetDate);
    }

    async function quickEditMeal(mealId, currentGrams, currentKcal, dateStr) {
        let body = {};
        if (currentGrams !== null) {
            const val = prompt('Nhập lại khối lượng mới (gram):', String(currentGrams));
            if (val === null) return;
            const g = Number(val);
            if (!g || g <= 0) {
                showToast('Khối lượng không hợp lệ.', 'warning');
                return;
            }
            body = { grams: g };
        } else {
            const val = prompt('Nhập lại tổng Kcal mới cho món 1 lần:', String(currentKcal));
            if (val === null) return;
            const k = Number(val);
            if (Number.isNaN(k) || k < 0) {
                showToast('Kcal không hợp lệ.', 'warning');
                return;
            }
            body = { kcal: k };
        }
        const res = await apiFetch(`/meals/${mealId}`, { method: 'PUT', body });
        showToast(res.message, 'success');
        await afterDayMutated(res.day, dateStr);
    }

    async function deleteMeal(mealId, dateStr) {
        if (!confirm('Xóa món ăn này khỏi nhật ký?')) return;
        const res = await apiFetch(`/meals/${mealId}`, { method: 'DELETE' });
        showToast(res.message, 'success');
        await afterDayMutated(res.day, dateStr);
    }

    // ================= WORKOUT MODAL =================
    function openWorkoutModal(dateStr = null) {
        state.modalTargetDate = dateStr || state.todayVn;
        document.getElementById('workout-modal-subtitle').textContent = `Ngày ${state.modalTargetDate}`;
        document.getElementById('form-add-workout').reset();
        document.getElementById('w-duration-input').value = 45;
        updateWorkoutPreview();
        openModal('modal-add-workout');
    }

    function updateWorkoutPreview() {
        const refWeight = (state.modalTargetDate === state.historyDate ? state.historyData?.reference_weight_kg : state.todayData?.reference_weight_kg) || 70;
        const manualKcal = Number(document.getElementById('w-kcal-input').value || 0);
        const met = Number(document.getElementById('w-met-input').value || 0);
        const mins = Number(document.getElementById('w-duration-input').value || 0);
        const est = manualKcal > 0 ? manualKcal : (met > 0 && mins > 0 ? met * refWeight * (mins / 60) : 0);
        document.getElementById('w-kcal-preview').textContent = `${fmtNum(est, 0)} kcal`;
    }

    async function deleteWorkout(workoutId, dateStr) {
        if (!confirm('Xóa bài tập này? TDEE của ngày sẽ được tính lại.')) return;
        const res = await apiFetch(`/activity/workouts/${workoutId}`, { method: 'DELETE' });
        showToast(res.message, 'success');
        await afterDayMutated(res.day, dateStr);
    }

    // ================= WEIGHT & CHART =================
    async function loadWeightTab() {
        const res = await apiFetch(`/weights?range=${state.weightRange}&page=${state.weightPage}`);
        state.weightPayload = res;
        renderWeightSummary(res.projection.summary, res.projection.goal_plan);
        renderWeightChart(res.projection);
        renderWeightHistoryTable(res.history);

        document.querySelectorAll('.weight-range-btn').forEach(btn => {
            const active = btn.dataset.range === state.weightRange;
            btn.className = active
                ? 'weight-range-btn px-3 py-1 rounded-lg text-xs font-bold bg-white dark:bg-slate-900 text-orange-600 dark:text-orange-400 shadow-sm'
                : 'weight-range-btn px-3 py-1 rounded-lg text-xs font-bold text-slate-500 dark:text-slate-400';
        });
    }

    function renderWeightSummary(sum, goalPlan = null) {
        document.getElementById('w-sum-actual').textContent = `${fmtNum(sum.current_actual_weight, 1)} kg`;
        document.getElementById('w-sum-actual-date').textContent = sum.latest_weight_date ? `Cập nhật: ${sum.latest_weight_date}` : 'Đang dùng cân bắt đầu';
        document.getElementById('w-sum-theory').textContent = `${fmtNum(sum.current_theoretical_weight, 2)} kg`;

        const vEl = document.getElementById('w-sum-variance');
        const sign = sum.variance > 0 ? '+' : '';
        vEl.textContent = `${sign}${fmtNum(sum.variance, 2)} kg`;
        vEl.className = Math.abs(sum.variance) <= 0.35
            ? 'font-mono text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1'
            : (sum.variance > 0
                ? 'font-mono text-2xl font-extrabold text-amber-600 dark:text-amber-400 mt-1'
                : 'font-mono text-2xl font-extrabold text-sky-600 dark:text-sky-400 mt-1');
        document.getElementById('w-sum-hint').textContent = sum.variance_hint;

        const lostEl = document.getElementById('w-sum-lost');
        lostEl.textContent = sum.total_lost_kg >= 0
            ? `-${fmtNum(sum.total_lost_kg, 1)} kg`
            : `+${fmtNum(Math.abs(sum.total_lost_kg), 1)} kg`;
        document.getElementById('w-sum-target-rem').textContent = `Mục tiêu: ${fmtNum(sum.target_weight_kg, 1)} kg (còn ${fmtNum(sum.remaining_to_target, 1)} kg)`;

        const etaEl = document.getElementById('w-sum-eta');
        if (etaEl && goalPlan) {
            etaEl.textContent = goalPlan.goal_type === 'maintain'
                ? 'Đã đạt cân nặng mục tiêu'
                : `Dự kiến: ~${goalPlan.estimated_days} ngày (${goalPlan.estimated_target_date})`;
        }
    }

    function renderWeightChart(projection) {
        const canvas = document.getElementById('weight-comparison-chart');
        if (!canvas || typeof Chart === 'undefined') return;

        if (state.weightChart) {
            state.weightChart.destroy();
        }

        const isDark = document.documentElement.classList.contains('dark');
        const gridColor = isDark ? 'rgba(148,163,184,0.12)' : 'rgba(15,23,42,0.07)';
        const textColor = isDark ? '#94a3b8' : '#64748b';

        const labels = projection.series.map(p => p.label);
        const actualData = projection.series.map(p => p.actual_weight);
        const theoryData = projection.series.map(p => p.theoretical_weight);
        const targetData = projection.series.map(() => projection.target_weight_kg);

        state.weightChart = new Chart(canvas, {
            type: 'line',
            data: {
                labels,
                datasets: [
                    {
                        label: 'Cân nặng thực tế (kg)',
                        data: actualData,
                        borderColor: '#f97316',
                        backgroundColor: 'rgba(249,115,22,0.15)',
                        borderWidth: 3,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        pointBackgroundColor: '#f97316',
                        tension: 0.25,
                        spanGaps: true,
                    },
                    {
                        label: 'Cân nặng lý thuyết (kg)',
                        data: theoryData,
                        borderColor: '#6366f1',
                        borderWidth: 2.5,
                        borderDash: [6, 5],
                        pointRadius: 2,
                        pointHoverRadius: 5,
                        tension: 0.2,
                    },
                    {
                        label: `Mục tiêu (${projection.target_weight_kg} kg)`,
                        data: targetData,
                        borderColor: '#10b981',
                        borderWidth: 1.5,
                        borderDash: [3, 3],
                        pointRadius: 0,
                        fill: false,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        position: 'top',
                        labels: { color: textColor, font: { family: 'Plus Jakarta Sans', size: 12, weight: 'bold' } },
                    },
                    tooltip: {
                        callbacks: {
                            afterBody: (items) => {
                                const idx = items[0]?.dataIndex;
                                const pt = projection.series[idx];
                                if (!pt) return '';
                                const lines = [];
                                if (pt.missing_log) lines.push('⚠ Không có log ăn uống ngày này');
                                else lines.push(`Nạp: ${fmtNum(pt.total_intake, 0)} / TDEE: ${fmtNum(pt.tdee, 0)} kcal`);
                                if (pt.note) lines.push(`Ghi chú: ${pt.note}`);
                                return lines;
                            },
                        },
                    },
                },
                scales: {
                    x: { ticks: { color: textColor }, grid: { color: gridColor } },
                    y: { ticks: { color: textColor, callback: v => `${v} kg` }, grid: { color: gridColor } },
                },
            },
        });
    }

    function renderWeightHistoryTable(history) {
        document.getElementById('w-history-count').textContent = `${history.total} bản ghi`;
        const tbody = document.getElementById('weight-history-tbody');
        if (!history.data || history.data.length === 0) {
            tbody.innerHTML = `<tr><td colspan="7" class="py-8 text-center text-xs text-slate-400">Chưa có bản ghi cân nặng nào. Hãy nhập cân nặng đầu tiên ở form phía trên!</td></tr>`;
            document.getElementById('weight-history-pagination').innerHTML = '';
            return;
        }

        tbody.innerHTML = history.data.map(row => {
            const deltaHtml = row.delta_kg === null
                ? '<span class="text-slate-400">--</span>'
                : `<span class="font-mono font-bold ${row.delta_kg <= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'}">${row.delta_kg > 0 ? '+' : ''}${fmtNum(row.delta_kg, 2)} kg</span>`;
            const varHtml = row.variance === null
                ? '<span class="text-slate-400">--</span>'
                : `<span class="font-mono font-semibold">${row.variance > 0 ? '+' : ''}${fmtNum(row.variance, 2)} kg</span>`;

            return `
                <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                    <td class="py-3 px-3 font-mono text-xs font-bold">${row.log_date}</td>
                    <td class="py-3 px-3 font-mono font-extrabold text-orange-600 dark:text-orange-400">${fmtNum(row.weight_kg, 1)} kg</td>
                    <td class="py-3 px-3">${deltaHtml}</td>
                    <td class="py-3 px-3 font-mono text-indigo-600 dark:text-indigo-400">${row.theoretical_weight !== null ? fmtNum(row.theoretical_weight, 2) + ' kg' : '--'}</td>
                    <td class="py-3 px-3">${varHtml}</td>
                    <td class="py-3 px-3 text-xs text-slate-500 dark:text-slate-400 max-w-[180px] truncate">${escapeHtml(row.note || '--')}</td>
                    <td class="py-3 px-3 text-right whitespace-nowrap">
                        <button type="button" onclick="window.FitnessApp.prefillWeightForm('${row.log_date}', ${row.weight_kg}, '${escapeHtml(row.note || '')}')" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline mr-2">Sửa</button>
                        <button type="button" onclick="window.FitnessApp.deleteWeightLog(${row.id})" class="text-xs font-bold text-rose-500 hover:underline">Xóa</button>
                    </td>
                </tr>
            `;
        }).join('');

        const pag = document.getElementById('weight-history-pagination');
        pag.innerHTML = `
            <span class="text-slate-400">Trang ${history.current_page} / ${history.last_page}</span>
            <div class="flex gap-2">
                <button type="button" ${history.current_page <= 1 ? 'disabled' : ''} onclick="window.FitnessApp.goWeightPage(${history.current_page - 1})" class="px-3 py-1 rounded-lg border border-slate-200 dark:border-slate-700 font-bold disabled:opacity-40">Trước</button>
                <button type="button" ${history.current_page >= history.last_page ? 'disabled' : ''} onclick="window.FitnessApp.goWeightPage(${history.current_page + 1})" class="px-3 py-1 rounded-lg border border-slate-200 dark:border-slate-700 font-bold disabled:opacity-40">Sau</button>
            </div>
        `;
    }

    function prefillWeightForm(date, kg, note) {
        document.getElementById('weight-date-input').value = date;
        document.getElementById('weight-kg-input').value = kg;
        document.getElementById('weight-note-input').value = note;
        document.getElementById('weight-kg-input').focus();
        showToast(`Đã nạp ngày ${date} vào form phía trên để chỉnh sửa.`, 'info');
    }

    async function deleteWeightLog(id) {
        if (!confirm('Xóa bản ghi cân nặng này? BMR/TDEE và biểu đồ sẽ tự động tính lại.')) return;
        const res = await apiFetch(`/weights/${id}`, { method: 'DELETE' });
        showToast(res.message, 'success');
        await loadWeightTab();
        const todayRes = await apiFetch(`/day?date=${state.todayVn}`);
        renderDashboard(todayRes.day);
    }

    // ================= HISTORY CALENDAR & INSPECTOR =================
    async function loadCalendarMonth(monthStr) {
        state.calendarMonth = monthStr;
        const res = await apiFetch(`/calendar?month=${monthStr}`);
        state.calendarDays = res.days || {};

        const [year, month] = monthStr.split('-').map(Number);
        document.getElementById('cal-month-title').textContent = `Tháng ${month} / ${year}`;

        const firstDay = new Date(year, month - 1, 1);
        const daysInMonth = new Date(year, month, 0).getDate();
        // Thứ 2 = 0 .. Chủ nhật = 6
        const startOffset = (firstDay.getDay() + 6) % 7;

        const grid = document.getElementById('cal-grid');
        let html = '';
        for (let i = 0; i < startOffset; i++) {
            html += `<div></div>`;
        }

        for (let d = 1; d <= daysInMonth; d++) {
            const key = `${year}-${String(month).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
            const info = state.calendarDays[key] || { status: 'empty' };
            const isSelected = key === state.historyDate;
            const isToday = key === state.todayVn;

            const dotClass = {
                green: 'bg-emerald-500',
                yellow: 'bg-amber-400',
                red: 'bg-rose-500',
                empty: 'bg-transparent',
            }[info.status] || 'bg-transparent';

            html += `
                <button type="button" onclick="window.FitnessApp.selectHistoryDate('${key}')"
                    class="flex flex-col items-center justify-center py-2 rounded-xl border text-xs font-bold transition
                    ${isSelected
                        ? 'border-orange-500 bg-orange-500 text-white shadow-sm'
                        : isToday
                            ? 'border-orange-300 dark:border-orange-500/60 bg-orange-50 dark:bg-orange-950/30 text-orange-600 dark:text-orange-400'
                            : 'border-transparent hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300'}">
                    <span>${d}</span>
                    <span class="w-1.5 h-1.5 rounded-full mt-1 ${isSelected ? 'bg-white' : dotClass}"></span>
                </button>
            `;
        }
        grid.innerHTML = html;
    }

    async function loadHistoryDay(dateStr) {
        state.historyDate = dateStr;
        const res = await apiFetch(`/day?date=${dateStr}`);
        renderHistoryDay(res.day);
    }

    function renderHistoryDay(day) {
        state.historyData = day;
        document.getElementById('hist-selected-date').textContent = day.date;
        document.getElementById('hist-meta-line').textContent = `Cân nặng tham chiếu: ${fmtNum(day.reference_weight_kg, 1)} kg • BMR: ${fmtNum(day.bmr, 0)} kcal`;
        document.getElementById('hist-tdee').textContent = `${fmtNum(day.tdee, 0)}`;
        document.getElementById('hist-intake').textContent = `${fmtNum(day.total_intake, 0)}`;
        document.getElementById('hist-deficit').textContent = day.actual_deficit >= 0
            ? `-${fmtNum(day.actual_deficit, 0)}`
            : `+${fmtNum(Math.abs(day.actual_deficit), 0)}`;
        document.getElementById('hist-macros').textContent = `${fmtNum(day.macros.protein, 0)}/${fmtNum(day.macros.carb, 0)}/${fmtNum(day.macros.fat, 0)}g`;

        document.getElementById('hist-steps-input').value = day.steps;
        document.getElementById('hist-walking-kcal').textContent = `+${fmtNum(day.walking_kcal, 0)} kcal`;

        renderWorkoutList('hist-workouts-list', day.workouts, day.date);

        const mealsBox = document.getElementById('hist-meals-list');
        mealsBox.innerHTML = Object.values(day.meals_by_type).map(group => {
            if (group.items.length === 0) return '';
            return `
                <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/50 border border-slate-100 dark:border-slate-800">
                    <div class="flex items-center justify-between text-xs font-extrabold mb-2">
                        <span>Bữa ${group.label}</span>
                        <span class="font-mono text-orange-600 dark:text-orange-400">${fmtNum(group.total_kcal, 0)} kcal</span>
                    </div>
                    <div class="space-y-1.5">
                        ${group.items.map(i => `
                            <div class="flex items-center justify-between text-xs gap-2">
                                <span class="truncate text-slate-700 dark:text-slate-300">${escapeHtml(i.food_name)} ${i.grams ? `(${fmtNum(i.grams, 0)}g)` : '(1 lần)'}</span>
                                <div class="flex items-center gap-2 flex-shrink-0">
                                    <span class="font-mono font-bold">${fmtNum(i.kcal, 0)}</span>
                                    <button type="button" onclick="window.FitnessApp.quickEditMeal(${i.id}, ${i.grams ?? 'null'}, ${i.kcal}, '${day.date}')" class="text-slate-400 hover:text-indigo-500"><i class="fa-solid fa-pen"></i></button>
                                    <button type="button" onclick="window.FitnessApp.deleteMeal(${i.id}, '${day.date}')" class="text-slate-400 hover:text-rose-500"><i class="fa-solid fa-trash-can"></i></button>
                                </div>
                            </div>
                        `).join('')}
                    </div>
                </div>
            `;
        }).join('') || `<div class="text-xs text-slate-400 text-center py-6">Chưa có món ăn nào trong ngày này. Bấm "+ Thêm món" để bổ sung.</div>`;
    }

    // ================= FOOD LIBRARY =================
    async function loadFoodLibrary() {
        const q = document.getElementById('lib-search-input').value || '';
        const cat = document.getElementById('lib-category-filter').value || 'all';
        const onlyCustom = document.getElementById('lib-only-custom').checked ? '1' : '0';

        const res = await apiFetch(`/foods?q=${encodeURIComponent(q)}&category=${encodeURIComponent(cat)}&only_custom=${onlyCustom}`);
        const foods = res.foods || [];
        const grid = document.getElementById('lib-foods-grid');
        if (foods.length === 0) {
            grid.innerHTML = `<div class="col-span-full text-center text-xs text-slate-400 py-10">Không tìm thấy thực phẩm phù hợp.</div>`;
            return;
        }

        grid.innerHTML = foods.map(f => `
            <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 flex flex-col justify-between gap-2">
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <h4 class="text-sm font-extrabold text-slate-900 dark:text-white leading-snug">${escapeHtml(f.name)}</h4>
                        <span class="font-mono text-xs font-extrabold text-orange-600 dark:text-orange-400 whitespace-nowrap">${fmtNum(f.kcal_per_100g, 0)} kcal</span>
                    </div>
                    <div class="flex items-center gap-1.5 mt-1">
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-slate-200/70 dark:bg-slate-700 text-slate-600 dark:text-slate-300">${escapeHtml(f.category)}</span>
                        ${f.is_custom ? '<span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-indigo-100 dark:bg-indigo-950 text-indigo-600 dark:text-indigo-300">Tự tạo</span>' : ''}
                    </div>
                </div>
                <div class="flex items-center justify-between pt-2 border-t border-slate-200/60 dark:border-slate-700/60 text-[11px] text-slate-500 dark:text-slate-400">
                    <span>P:${f.protein_per_100g}g &bull; C:${f.carb_per_100g}g &bull; F:${f.fat_per_100g}g</span>
                    ${f.is_custom ? `
                        <div class="flex gap-2">
                            <button type="button" onclick='window.FitnessApp.openFoodEditorModal(${JSON.stringify(f)})' class="font-bold text-indigo-600 dark:text-indigo-400 hover:underline">Sửa</button>
                            <button type="button" onclick="window.FitnessApp.deleteCustomFood(${f.id})" class="font-bold text-rose-500 hover:underline">Xóa</button>
                        </div>
                    ` : '<span class="text-[10px] opacity-60">Chuẩn VN</span>'}
                </div>
            </div>
        `).join('');
    }

    function openFoodEditorModal(food = null) {
        document.getElementById('food-editor-title').textContent = food ? 'Chỉnh sửa thực phẩm cá nhân' : 'Thêm thực phẩm cá nhân';
        document.getElementById('fe-id').value = food ? food.id : '';
        document.getElementById('fe-name').value = food ? food.name : '';
        document.getElementById('fe-category').value = food ? food.category : 'Đạm';
        document.getElementById('fe-kcal').value = food ? food.kcal_per_100g : '';
        document.getElementById('fe-p').value = food ? food.protein_per_100g : 0;
        document.getElementById('fe-c').value = food ? food.carb_per_100g : 0;
        document.getElementById('fe-f').value = food ? food.fat_per_100g : 0;
        openModal('modal-food-editor');
    }

    function openFoodImportModal() {
        document.getElementById('form-import-excel').reset();
        document.getElementById('form-import-sql').reset();
        const resBox = document.getElementById('import-result-box');
        resBox.classList.add('hidden');
        resBox.innerHTML = '';
        setImportTabUI('excel');
        openModal('modal-food-import');
    }

    function setImportTabUI(tab) {
        document.querySelectorAll('.import-tab-btn').forEach(btn => {
            const active = btn.dataset.importTab === tab;
            btn.className = active
                ? 'import-tab-btn py-2 rounded-lg text-xs font-bold transition bg-white dark:bg-slate-900 text-emerald-600 dark:text-emerald-400 shadow-sm'
                : 'import-tab-btn py-2 rounded-lg text-xs font-bold transition text-slate-500 dark:text-slate-400';
        });
        document.getElementById('form-import-excel').classList.toggle('hidden', tab !== 'excel');
        document.getElementById('form-import-sql').classList.toggle('hidden', tab !== 'sql');
    }

    function renderImportResult(res) {
        const box = document.getElementById('import-result-box');
        const s = res.summary || { imported: 0, updated: 0, skipped: 0, errors: [] };
        box.className = 'rounded-2xl p-3.5 text-xs space-y-1.5 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-500/40 text-emerald-800 dark:text-emerald-200';
        let html = `<div class="font-extrabold"><i class="fa-solid fa-circle-check mr-1"></i> ${escapeHtml(res.message)}</div>`;
        html += `<div>Thêm mới: <strong>${s.imported}</strong> &bull; Cập nhật: <strong>${s.updated}</strong> &bull; Bỏ qua: <strong>${s.skipped}</strong></div>`;
        if (s.errors && s.errors.length > 0) {
            html += `<div class="pt-1.5 border-t border-emerald-200/70 dark:border-emerald-700/50 text-amber-700 dark:text-amber-300 space-y-0.5">`
                + s.errors.map(err => `<div>• ${escapeHtml(err)}</div>`).join('')
                + `</div>`;
        }
        box.innerHTML = html;
        box.classList.remove('hidden');
    }

    async function deleteCustomFood(id) {
        if (!confirm('Xóa thực phẩm tự tạo này khỏi thư viện?')) return;
        const res = await apiFetch(`/foods/${id}`, { method: 'DELETE' });
        showToast(res.message, 'success');
        await loadFoodLibrary();
    }

    // ================= PROFILE & REALISTIC GOAL PLANNER =================
    function evaluateGoalRealismClient() {
        const gender = document.getElementById('prof-gender').value || 'male';
        const age = Math.max(12, Number(document.getElementById('prof-age').value || 25));
        const heightCm = Math.max(120, Number(document.getElementById('prof-height').value || 170));
        const startWeight = Math.max(30, Number(document.getElementById('prof-start-weight').value || 70));
        const targetWeight = Math.max(30, Number(document.getElementById('prof-target-weight').value || 65));
        const currentWeight = state.todayData?.reference_weight_kg || startWeight;

        const heightM = heightCm / 100;
        const bmiCurrent = +(currentWeight / (heightM * heightM)).toFixed(1);
        const bmiTarget = +(targetWeight / (heightM * heightM)).toFixed(1);
        const minHealthyWeight = +(18.5 * heightM * heightM).toFixed(1);

        const bmrBase = (10 * currentWeight) + (6.25 * heightCm) - (5 * age);
        const bmr = gender === 'female' ? bmrBase - 161 : bmrBase + 5;
        const sedentaryTdee = Math.round(bmr * 1.2);
        const safeFloor = gender === 'female' ? 1200 : 1500;

        const diffKg = +(currentWeight - targetWeight).toFixed(2);
        const absDiff = Math.abs(diffKg);
        const goalType = absDiff < 0.05 ? 'maintain' : (diffKg > 0 ? 'lose' : 'gain');

        const roundStep = (v) => Math.max(0.10, Math.floor(v * 20) / 20);
        let recMax = 0, hardMax = 0, minW = 0;

        if (goalType === 'lose') {
            const byPctOpt = Math.min(1.00, currentWeight * 0.01);
            const byCalOpt = Math.max(0.25, (sedentaryTdee - safeFloor) / 1100);
            recMax = roundStep(Math.min(byPctOpt, byCalOpt));

            const byPctHard = Math.min(1.25, currentWeight * 0.0125);
            const byCalHard = Math.max(0.30, ((sedentaryTdee - safeFloor) + 300) / 1100);
            hardMax = roundStep(Math.min(1.25, byPctHard, byCalHard));
            if (hardMax < recMax) recMax = hardMax;
            minW = 0.10;
        } else if (goalType === 'gain') {
            recMax = 0.35;
            hardMax = 0.50;
            minW = 0.10;
        }

        const inputEl = document.getElementById('prof-weekly-goal');
        const sliderEl = document.getElementById('prof-weekly-slider');
        let weekly = Number(inputEl.value || 0);

        if (goalType === 'maintain') {
            weekly = 0;
            inputEl.value = '0.00';
            inputEl.disabled = true;
            sliderEl.disabled = true;
            sliderEl.min = 0;
            sliderEl.max = 0;
            sliderEl.value = 0;
        } else {
            inputEl.disabled = false;
            sliderEl.disabled = false;
            sliderEl.min = minW.toFixed(2);
            sliderEl.max = hardMax.toFixed(2);
            inputEl.max = hardMax.toFixed(2);
            if (weekly <= 0) weekly = Math.min(0.50, recMax);
            sliderEl.value = Math.min(hardMax, Math.max(minW, weekly)).toFixed(2);
        }

        // Cập nhật trạng thái nút chọn nhanh
        document.querySelectorAll('.weekly-preset-btn').forEach(btn => {
            const val = Number(btn.dataset.weekly);
            const disabled = goalType === 'maintain' || val > hardMax + 0.001;
            const active = !disabled && Math.abs(val - weekly) < 0.01;
            btn.disabled = disabled;
            btn.className = disabled
                ? 'weekly-preset-btn px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-800 bg-slate-100 dark:bg-slate-900/40 text-[11px] font-bold text-slate-400 line-through opacity-50 cursor-not-allowed'
                : active
                    ? 'weekly-preset-btn px-2.5 py-1 rounded-lg border border-orange-500 bg-orange-500 text-white text-[11px] font-bold transition'
                    : 'weekly-preset-btn px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-[11px] font-bold hover:border-orange-400 transition';
        });

        const dailyDelta = Math.round(weekly * 1100);
        const dailyDeficit = goalType === 'lose' ? dailyDelta : (goalType === 'gain' ? -dailyDelta : 0);
        const projIntake = sedentaryTdee - dailyDeficit;

        let estDays = 0;
        let estDateStr = state.todayVn;
        if (goalType !== 'maintain' && weekly > 0) {
            estDays = Math.ceil((absDiff / weekly) * 7);
            const dt = new Date(`${state.todayVn}T00:00:00`);
            dt.setDate(dt.getDate() + estDays);
            estDateStr = `${String(dt.getDate()).padStart(2, '0')}/${String(dt.getMonth() + 1).padStart(2, '0')}/${dt.getFullYear()}`;
        }

        const warnings = [];
        let status = 'optimal';

        if (bmiTarget < 16.0) {
            status = 'unrealistic';
            warnings.push(`Cân nặng mục tiêu (${targetWeight} kg) cho BMI ${bmiTarget} — mức suy dinh dưỡng nguy hiểm. Tối thiểu lành mạnh cho ${heightCm} cm là ${minHealthyWeight} kg (BMI 18.5).`);
        } else if (bmiTarget < 18.5 && goalType === 'lose') {
            status = 'caution';
            warnings.push(`BMI mục tiêu ${bmiTarget} (< 18.5 - thiếu cân). Khuyến nghị đặt mục tiêu từ ${minHealthyWeight} kg trở lên.`);
        }

        if (goalType !== 'maintain') {
            if (weekly > hardMax + 0.001) {
                status = 'unrealistic';
                warnings.push(`Mức ${goalType === 'lose' ? 'giảm' : 'tăng'} ${weekly.toFixed(2)} kg/tuần vượt quá giới hạn an toàn cho thể trạng ${currentWeight} kg (tối đa cho phép: ${hardMax.toFixed(2)} kg/tuần).`);
            } else if (weekly > recMax + 0.001) {
                if (status !== 'unrealistic') status = 'caution';
                warnings.push(`Tốc độ ${weekly.toFixed(2)} kg/tuần khá cao so với thể trạng (mức tối ưu: ≤ ${recMax.toFixed(2)} kg/tuần). Nên kết hợp tập luyện để tránh mệt mỏi/mất cơ.`);
            }
            if (goalType === 'lose' && projIntake < safeFloor && status !== 'unrealistic') {
                status = 'caution';
                warnings.push(`Nếu ít vận động, mức ăn dự kiến (~${fmtNum(projIntake, 0)} kcal/ngày) thấp hơn sàn an toàn (${fmtNum(safeFloor, 0)} kcal). Hãy tăng đi bộ/tập luyện hoặc hạ tốc độ xuống ≤ ${recMax.toFixed(2)} kg/tuần.`);
            }
        }

        // Render UI
        document.getElementById('prof-goal-type-label').textContent = goalType === 'lose'
            ? 'Tốc độ giảm cân mỗi tuần (kg/tuần)'
            : (goalType === 'gain' ? 'Tốc độ tăng cân mỗi tuần (kg/tuần)' : 'Chế độ giữ cân (0 kg/tuần)');

        document.getElementById('prof-limits-hint').textContent = goalType === 'maintain'
            ? `Cân nặng hiện tại (${currentWeight} kg) đã khớp mục tiêu.`
            : `Thể trạng ${currentWeight} kg • Mức tối ưu: ≤ ${recMax.toFixed(2)} kg/tuần • Trần an toàn: ${hardMax.toFixed(2)} kg/tuần`;

        document.getElementById('prof-est-days').textContent = goalType === 'maintain' ? '0 ngày' : `~${estDays} ngày`;
        document.getElementById('prof-est-date').textContent = goalType === 'maintain' ? 'Đã đạt' : estDateStr;
        document.getElementById('prof-est-deficit').textContent = goalType === 'maintain'
            ? '0 kcal'
            : `${dailyDeficit > 0 ? '-' : '+'}${fmtNum(Math.abs(dailyDeficit), 0)} kcal`;
        document.getElementById('prof-est-bmi').textContent = `${bmiCurrent} → ${bmiTarget}`;

        const alertBox = document.getElementById('prof-realism-alert');
        const saveBtn = document.getElementById('btn-save-profile');
        if (status === 'unrealistic') {
            alertBox.className = 'rounded-xl p-3 text-xs leading-relaxed bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-500/40 text-rose-700 dark:text-rose-300';
            alertBox.innerHTML = `<div class="font-extrabold mb-1"><i class="fa-solid fa-circle-xmark mr-1"></i> Mục tiêu không thực tế — Vui lòng điều chỉnh:</div>` + warnings.map(w => `<div>• ${escapeHtml(w)}</div>`).join('');
            saveBtn.disabled = true;
        } else if (status === 'caution') {
            alertBox.className = 'rounded-xl p-3 text-xs leading-relaxed bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-500/40 text-amber-800 dark:text-amber-200';
            alertBox.innerHTML = `<div class="font-extrabold mb-1"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Lưu ý theo thể trạng:</div>` + warnings.map(w => `<div>• ${escapeHtml(w)}</div>`).join('');
            saveBtn.disabled = false;
        } else {
            alertBox.className = 'rounded-xl p-3 text-xs leading-relaxed bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-500/40 text-emerald-700 dark:text-emerald-300';
            alertBox.innerHTML = `<i class="fa-solid fa-circle-check mr-1"></i> <strong>Lộ trình thực tế & bền vững:</strong> Phù hợp với thể trạng hiện tại (${currentWeight} kg, BMR ~${fmtNum(bmr, 0)} kcal, TDEE nền ~${fmtNum(sedentaryTdee, 0)} kcal).`;
            saveBtn.disabled = false;
        }
    }

    function populateProfileForm(prof) {
        if (!prof) return;
        document.getElementById('prof-gender').value = prof.gender || 'male';
        document.getElementById('prof-age').value = prof.age ?? 26;
        document.getElementById('prof-height').value = prof.height_cm ?? 170;
        document.getElementById('prof-start-weight').value = prof.start_weight_kg ?? 70;
        document.getElementById('prof-target-weight').value = prof.target_weight_kg ?? 65;
        document.getElementById('prof-start-date').value = prof.start_date || state.todayVn;
        document.getElementById('prof-weekly-goal').value = Number(prof.weekly_goal_kg ?? 0.5).toFixed(2);
        evaluateGoalRealismClient();
    }

    // ================= MIDNIGHT AUTO-RESET WATCHER =================
    function startMidnightWatcher() {
        setInterval(async () => {
            const localToday = getLocalDateString();
            if (localToday !== state.todayVn) {
                try {
                    const res = await apiFetch(`/day?date=${localToday}`);
                    state.todayVn = res.day.today_vn || localToday;
                    state.historyDate = state.todayVn;
                    state.calendarMonth = state.todayVn.slice(0, 7);
                    renderDashboard(res.day);
                    document.getElementById('weight-date-input').value = state.todayVn;
                    showToast(`Đã bước sang ngày mới (${state.todayVn})! Dashboard đã tự động làm mới.`, 'info');
                } catch (_) {
                    // Bỏ qua nếu mạng tạm gián đoạn
                }
            }
        }, 30000);
    }

    // ================= EVENT BINDINGS =================
    function bindEvents() {
        document.querySelectorAll('.nav-tab-btn, .nav-tab-mobile').forEach(btn => {
            btn.addEventListener('click', () => switchTab(btn.dataset.tab));
        });

        document.getElementById('btn-toggle-theme').addEventListener('click', toggleTheme);

        // Save steps (Today)
        document.getElementById('btn-save-steps').addEventListener('click', async () => {
            const steps = Number(document.getElementById('dash-steps-input').value || 0);
            const res = await apiFetch('/activity/steps', {
                method: 'POST',
                body: { log_date: state.todayVn, steps },
            });
            showToast(res.message, 'success');
            renderDashboard(res.day);
        });

        // Save steps (History)
        document.getElementById('btn-hist-save-steps').addEventListener('click', async () => {
            const steps = Number(document.getElementById('hist-steps-input').value || 0);
            const res = await apiFetch('/activity/steps', {
                method: 'POST',
                body: { log_date: state.historyDate, steps },
            });
            showToast(res.message, 'success');
            await afterDayMutated(res.day, state.historyDate);
        });

        // Meal modal selectors
        document.querySelectorAll('.meal-type-pill').forEach(btn => {
            btn.addEventListener('click', () => setMealTypeUI(btn.dataset.mealType));
        });
        document.querySelectorAll('.meal-mode-btn').forEach(btn => {
            btn.addEventListener('click', () => setMealModeUI(btn.dataset.mealMode));
        });

        let searchTimer = null;
        document.getElementById('modal-food-search').addEventListener('input', (e) => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => searchModalFoods(e.target.value), 200);
        });

        document.getElementById('btn-clear-sel-food').addEventListener('click', () => {
            state.selectedFood = null;
            document.getElementById('modal-selected-food-box').classList.add('hidden');
        });
        document.getElementById('sel-food-grams').addEventListener('input', updateSelectedFoodPreview);
        document.querySelectorAll('.preset-g-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                document.getElementById('sel-food-grams').value = btn.dataset.presetG;
                updateSelectedFoodPreview();
            });
        });
        document.getElementById('btn-submit-library-meal').addEventListener('click', submitLibraryMeal);

        // Mode 2: Reusable Food + Meal
        document.getElementById('form-meal-reusable').addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            const res = await apiFetch('/meals', {
                method: 'POST',
                body: {
                    log_date: state.modalTargetDate,
                    meal_type: state.modalMealType,
                    mode: 'create_reusable',
                    name: fd.get('name'),
                    category: fd.get('category'),
                    kcal_per_100g: Number(fd.get('kcal_per_100g')),
                    protein_per_100g: Number(fd.get('protein_per_100g') || 0),
                    carb_per_100g: Number(fd.get('carb_per_100g') || 0),
                    fat_per_100g: Number(fd.get('fat_per_100g') || 0),
                    grams: Number(fd.get('grams')),
                },
            });
            showToast(res.message, 'success');
            closeModal('modal-add-meal');
            await afterDayMutated(res.day, state.modalTargetDate);
        });

        // Mode 3: One-time Meal
        document.getElementById('form-meal-onetime').addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            const res = await apiFetch('/meals', {
                method: 'POST',
                body: {
                    log_date: state.modalTargetDate,
                    meal_type: state.modalMealType,
                    mode: 'one_time',
                    food_name: fd.get('food_name'),
                    kcal: Number(fd.get('kcal')),
                    protein: Number(fd.get('protein') || 0),
                    carb: Number(fd.get('carb') || 0),
                    fat: Number(fd.get('fat') || 0),
                },
            });
            showToast(res.message, 'success');
            closeModal('modal-add-meal');
            await afterDayMutated(res.day, state.modalTargetDate);
        });

        // Workout Modal
        document.querySelectorAll('.workout-preset-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                document.getElementById('w-name-input').value = btn.dataset.wName;
                document.getElementById('w-met-input').value = btn.dataset.wMet;
                document.getElementById('w-kcal-input').value = '';
                updateWorkoutPreview();
            });
        });
        ['w-duration-input', 'w-met-input', 'w-kcal-input'].forEach(id => {
            document.getElementById(id).addEventListener('input', updateWorkoutPreview);
        });
        document.getElementById('form-add-workout').addEventListener('submit', async (e) => {
            e.preventDefault();
            const metVal = document.getElementById('w-met-input').value;
            const kcalVal = document.getElementById('w-kcal-input').value;
            const res = await apiFetch('/activity/workouts', {
                method: 'POST',
                body: {
                    log_date: state.modalTargetDate,
                    name: document.getElementById('w-name-input').value,
                    duration_min: Number(document.getElementById('w-duration-input').value),
                    met_value: metVal !== '' ? Number(metVal) : null,
                    kcal_burned: kcalVal !== '' ? Number(kcalVal) : null,
                },
            });
            showToast(res.message, 'success');
            closeModal('modal-add-workout');
            await afterDayMutated(res.day, state.modalTargetDate);
        });

        // Weight Form & Range Buttons
        document.getElementById('form-weight-log').addEventListener('submit', async (e) => {
            e.preventDefault();
            const res = await apiFetch('/weights', {
                method: 'POST',
                body: {
                    log_date: document.getElementById('weight-date-input').value,
                    weight_kg: Number(document.getElementById('weight-kg-input').value),
                    note: document.getElementById('weight-note-input').value,
                },
            });
            showToast(res.message, 'success');
            document.getElementById('weight-note-input').value = '';
            state.weightPage = 1;
            await loadWeightTab();
            const todayRes = await apiFetch(`/day?date=${state.todayVn}`);
            renderDashboard(todayRes.day);
        });

        document.querySelectorAll('.weight-range-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                state.weightRange = btn.dataset.range;
                loadWeightTab();
            });
        });

        // Calendar Prev/Next Month
        const shiftMonth = (delta) => {
            const [y, m] = state.calendarMonth.split('-').map(Number);
            const dt = new Date(y, m - 1 + delta, 1);
            const nextStr = `${dt.getFullYear()}-${String(dt.getMonth() + 1).padStart(2, '0')}`;
            loadCalendarMonth(nextStr);
        };
        document.getElementById('cal-prev-month').addEventListener('click', () => shiftMonth(-1));
        document.getElementById('cal-next-month').addEventListener('click', () => shiftMonth(1));

        // Food Library filters
        let libTimer = null;
        document.getElementById('lib-search-input').addEventListener('input', () => {
            clearTimeout(libTimer);
            libTimer = setTimeout(loadFoodLibrary, 220);
        });
        document.getElementById('lib-category-filter').addEventListener('change', loadFoodLibrary);
        document.getElementById('lib-only-custom').addEventListener('change', loadFoodLibrary);

        // Food Import Modal bindings
        document.querySelectorAll('.import-tab-btn').forEach(btn => {
            btn.addEventListener('click', () => setImportTabUI(btn.dataset.importTab));
        });

        document.getElementById('btn-fill-sample-sql').addEventListener('click', () => {
            document.getElementById('import-sql-text').value =
`INSERT INTO foods (name, category, kcal_per_100g, protein_per_100g, carb_per_100g, fat_per_100g) VALUES
('Ức gà áp chảo mật ong', 'Đạm', 185, 29.5, 4.5, 4.8),
('Cơm gạo lứt trộn đậu đen', 'Tinh bột', 128, 4.2, 25.6, 1.1),
('Salad ức gà sốt mè rang', 'Rau củ', 112, 11.4, 6.2, 4.5);`;
        });

        document.getElementById('form-import-excel').addEventListener('submit', async (e) => {
            e.preventDefault();
            const fileInput = document.getElementById('import-excel-file');
            if (!fileInput.files || !fileInput.files[0]) {
                showToast('Vui lòng chọn file Excel (.xlsx) hoặc CSV (.csv).', 'warning');
                return;
            }
            const fd = new FormData();
            fd.append('type', 'excel');
            fd.append('file', fileInput.files[0]);
            const res = await apiFetch('/foods/import', { method: 'POST', body: fd });
            showToast(res.message, 'success');
            renderImportResult(res);
            await loadFoodLibrary();
        });

        document.getElementById('form-import-sql').addEventListener('submit', async (e) => {
            e.preventDefault();
            const fileInput = document.getElementById('import-sql-file');
            const sqlText = document.getElementById('import-sql-text').value.trim();
            const fd = new FormData();
            fd.append('type', 'sql');
            if (fileInput.files && fileInput.files[0]) {
                fd.append('file', fileInput.files[0]);
            } else if (sqlText !== '') {
                fd.append('sql_text', sqlText);
            } else {
                showToast('Vui lòng chọn file .sql hoặc dán câu lệnh INSERT INTO foods.', 'warning');
                return;
            }
            const res = await apiFetch('/foods/import', { method: 'POST', body: fd });
            showToast(res.message, 'success');
            renderImportResult(res);
            await loadFoodLibrary();
        });

        // Food Editor Modal submit
        document.getElementById('form-food-editor').addEventListener('submit', async (e) => {
            e.preventDefault();
            const id = document.getElementById('fe-id').value;
            const payload = {
                name: document.getElementById('fe-name').value,
                category: document.getElementById('fe-category').value,
                kcal_per_100g: Number(document.getElementById('fe-kcal').value),
                protein_per_100g: Number(document.getElementById('fe-p').value || 0),
                carb_per_100g: Number(document.getElementById('fe-c').value || 0),
                fat_per_100g: Number(document.getElementById('fe-f').value || 0),
            };
            const res = id
                ? await apiFetch(`/foods/${id}`, { method: 'PUT', body: payload })
                : await apiFetch('/foods', { method: 'POST', body: payload });
            showToast(res.message, 'success');
            closeModal('modal-food-editor');
            await loadFoodLibrary();
        });

        // Profile realtime realistic goal calculator bindings
        ['prof-gender', 'prof-age', 'prof-height', 'prof-start-weight', 'prof-target-weight', 'prof-weekly-goal'].forEach(id => {
            const el = document.getElementById(id);
            if (el) {
                el.addEventListener('input', evaluateGoalRealismClient);
                el.addEventListener('change', evaluateGoalRealismClient);
            }
        });
        document.getElementById('prof-weekly-slider').addEventListener('input', (e) => {
            document.getElementById('prof-weekly-goal').value = Number(e.target.value).toFixed(2);
            evaluateGoalRealismClient();
        });
        document.querySelectorAll('.weekly-preset-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                if (btn.disabled) return;
                document.getElementById('prof-weekly-goal').value = Number(btn.dataset.weekly).toFixed(2);
                evaluateGoalRealismClient();
            });
        });

        // Profile settings form
        document.getElementById('form-profile-settings').addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            const res = await apiFetch('/profile', {
                method: 'PUT',
                body: {
                    gender: fd.get('gender'),
                    age: Number(fd.get('age')),
                    height_cm: Number(fd.get('height_cm')),
                    start_weight_kg: Number(fd.get('start_weight_kg')),
                    target_weight_kg: Number(fd.get('target_weight_kg')),
                    start_date: fd.get('start_date'),
                    weekly_goal_kg: Number(document.getElementById('prof-weekly-goal').value || 0),
                },
            });
            showToast(res.message, 'success');
            renderDashboard(res.day);
            populateProfileForm(res.day.profile);
        });

        // Demo Data buttons
        document.getElementById('btn-seed-demo').addEventListener('click', async () => {
            if (!confirm('Tạo 14 ngày dữ liệu mẫu (sẽ ghi đè dữ liệu ăn uống & cân nặng hiện tại của riêng bạn)?')) return;
            const res = await apiFetch('/demo/seed', { method: 'POST' });
            showToast(res.message, 'success');
            renderDashboard(res.day);
            populateProfileForm(res.day.profile);
        });

        document.getElementById('btn-clear-data').addEventListener('click', async () => {
            if (!confirm('Bạn chắc chắn muốn xóa sạch toàn bộ dữ liệu theo dõi của riêng bạn? Thao tác này không thể hoàn tác.')) return;
            const res = await apiFetch('/demo/clear', { method: 'DELETE' });
            showToast(res.message, 'warning');
            renderDashboard(res.day);
            populateProfileForm(res.day.profile);
        });
    }

    // ================= PUBLIC API =================
    window.FitnessApp = {
        state,
        goToTab: switchTab,
        openAddMealModal,
        openWorkoutModal,
        openFoodEditorModal,
        openFoodImportModal,
        closeModal,
        selectFoodForMeal,
        quickEditMeal,
        deleteMeal,
        deleteWorkout,
        deleteCustomFood,
        prefillWeightForm,
        deleteWeightLog,
        goWeightPage: (page) => {
            state.weightPage = page;
            loadWeightTab();
        },
        selectHistoryDate: (dateStr) => {
            loadHistoryDay(dateStr);
            loadCalendarMonth(state.calendarMonth);
        },
    };

    // ================= INIT =================
    document.addEventListener('DOMContentLoaded', () => {
        bindEvents();
        switchTab('dashboard');
        renderDashboard(state.todayData);
        populateProfileForm(state.todayData?.profile);
        startMidnightWatcher();
    });
})();
