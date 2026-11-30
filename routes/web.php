<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Fitness\FitnessDashboardController;
use App\Http\Controllers\Fitness\FitnessProfileController;
use App\Http\Controllers\Fitness\FoodController;
use App\Http\Controllers\Fitness\MealEntryController;
use App\Http\Controllers\Fitness\WeightLogController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

// Trang chủ (hiển thị trạng thái đăng nhập hoặc chưa đăng nhập)
Route::get('/', [HomeController::class, 'index'])->name('home');

// Endpoint chẩn đoán kết nối DB tạm thời (không lộ thông tin nhạy cảm)
Route::get('/db-health', function () {
    $cfg = config('database.connections.mysql');
    $sslCa = $cfg['options'][\PDO::MYSQL_ATTR_SSL_CA] ?? null;
    try {
        \Illuminate\Support\Facades\DB::connection()->getPdo();

        $migrated = null;
        if (request()->query('migrate') === '1' && !\Illuminate\Support\Facades\Schema::hasTable('fitness_profiles')) {
            \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
            \Illuminate\Support\Facades\Artisan::call('db:seed', [
                '--class' => \Database\Seeders\VietnameseFoodSeeder::class,
                '--force' => true,
            ]);
            $migrated = trim(\Illuminate\Support\Facades\Artisan::output());
        }

        $tables = collect(\Illuminate\Support\Facades\DB::select('SHOW TABLES'))
            ->map(fn ($r) => array_values((array) $r)[0] ?? null)
            ->filter()
            ->values()
            ->all();
        $foodsCount = in_array('foods', $tables, true)
            ? \Illuminate\Support\Facades\DB::table('foods')->count()
            : 0;

        return response()->json([
            'connected' => true,
            'database' => $cfg['database'] ?? null,
            'migrated' => $migrated,
            'tables' => $tables,
            'foods_count' => $foodsCount,
        ]);
    } catch (\Throwable $e) {
        return response()->json([
            'connected' => false,
            'driver' => config('database.default'),
            'port' => $cfg['port'] ?? null,
            'database' => $cfg['database'] ?? null,
            'is_tidb' => str_contains((string) ($cfg['host'] ?? ''), 'tidbcloud.com'),
            'ssl_ca_used' => $sslCa,
            'ssl_ca_exists' => $sslCa ? is_file($sslCa) : false,
            'error' => $e->getMessage(),
        ], 500);
    }
});

// Mô phỏng 3D ngã tư đèn giao thông 4 chiều (Three.js)
Route::view('/traffic-simulation', 'traffic-simulation')->name('traffic.simulation');

// Game thả & gộp vật thể vật lý (Merge Drop Physics)
Route::view('/merge-drop-game', 'merge-drop-game')->name('merge.game');

// Nhóm route dành cho khách chưa đăng nhập (guest)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');

    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post');
});

// Nhóm route dành cho người dùng đã đăng nhập (auth)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    // Hỗ trợ GET logout để người dùng dễ dàng kiểm tra hoặc click link trực tiếp
    Route::get('/logout', [AuthController::class, 'logout'])->name('logout.get');

    // Module Theo dõi Calo, TDEE động & Cân nặng
    Route::prefix('fitness')->name('fitness.')->group(function () {
        Route::get('/', [FitnessDashboardController::class, 'index'])->name('index');

        Route::prefix('api')->name('api.')->group(function () {
            Route::get('/day', [FitnessDashboardController::class, 'showDay'])->name('day');
            Route::get('/calendar', [FitnessDashboardController::class, 'calendarMonth'])->name('calendar');
            Route::post('/activity/steps', [FitnessDashboardController::class, 'updateSteps'])->name('activity.steps');
            Route::post('/activity/workouts', [FitnessDashboardController::class, 'storeWorkout'])->name('activity.workouts.store');
            Route::delete('/activity/workouts/{workout}', [FitnessDashboardController::class, 'destroyWorkout'])->name('activity.workouts.destroy');

            Route::post('/meals', [MealEntryController::class, 'store'])->name('meals.store');
            Route::put('/meals/{mealEntry}', [MealEntryController::class, 'update'])->name('meals.update');
            Route::delete('/meals/{mealEntry}', [MealEntryController::class, 'destroy'])->name('meals.destroy');

            Route::get('/foods', [FoodController::class, 'index'])->name('foods.index');
            Route::post('/foods', [FoodController::class, 'store'])->name('foods.store');
            Route::put('/foods/{food}', [FoodController::class, 'update'])->name('foods.update');
            Route::delete('/foods/{food}', [FoodController::class, 'destroy'])->name('foods.destroy');

            Route::get('/weights', [WeightLogController::class, 'index'])->name('weights.index');
            Route::post('/weights', [WeightLogController::class, 'store'])->name('weights.store');
            Route::delete('/weights/{weightLog}', [WeightLogController::class, 'destroy'])->name('weights.destroy');

            Route::put('/profile', [FitnessProfileController::class, 'update'])->name('profile.update');
            Route::post('/demo/seed', [FitnessProfileController::class, 'seedDemo'])->name('demo.seed');
            Route::delete('/demo/clear', [FitnessProfileController::class, 'clearData'])->name('demo.clear');
        });
    });
});
