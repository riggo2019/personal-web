<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    /**
     * Trang chủ hiển thị trạng thái đăng nhập
     */
    public function index()
    {
        $isLoggedIn = false;
        $user = null;
        $totalUsers = 0;
        $recentUsers = collect();

        try {
            $isLoggedIn = Auth::check();
            $user = Auth::user();
            $totalUsers = User::count();
            $recentUsers = User::latest()->take(5)->get();
        } catch (\Throwable $e) {
            // Tránh lỗi 500 trang chủ khi chưa kết nối hoặc chưa migrate Cloud DB
        }

        return view('home', compact('isLoggedIn', 'user', 'totalUsers', 'recentUsers'));
    }
}
