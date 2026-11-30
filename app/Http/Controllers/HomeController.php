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
        $isLoggedIn = Auth::check();
        $user = Auth::user();
        $totalUsers = User::count();
        $recentUsers = User::latest()->take(5)->get();

        return view('home', compact('isLoggedIn', 'user', 'totalUsers', 'recentUsers'));
    }
}
