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

        try {
            $isLoggedIn = Auth::check();
            $user = $isLoggedIn ? Auth::user() : null;
        } catch (\Throwable $e) {
            // Tránh lỗi 500 trang chủ khi DB chưa sẵn sàng
        }

        return view('home', compact('isLoggedIn', 'user'));
    }
}
