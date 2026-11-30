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
            Route::get('/foods/template/{format}', [FoodController::class, 'downloadTemplate'])
                ->whereIn('format', ['xlsx', 'csv', 'sql'])
                ->name('foods.template');
            Route::post('/foods/import', [FoodController::class, 'import'])->name('foods.import');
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
