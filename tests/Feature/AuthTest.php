<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_shows_guest_status_when_not_logged_in(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('CHƯA ĐĂNG NHẬP');
        $response->assertSee('Đăng nhập');
        $response->assertSee('Đăng ký');
    }

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('Đăng Nhập');
    }

    public function test_register_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
        $response->assertSee('Tạo Tài Khoản');
    }

    public function test_users_can_register_and_automatically_log_in(): void
    {
        $response = $this->post('/register', [
            'name' => 'Nguyễn Văn Test',
            'email' => 'testuser@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('home'));

        $this->assertDatabaseHas('users', [
            'name' => 'Nguyễn Văn Test',
            'email' => 'testuser@example.com',
        ]);

        // Home page should now show authenticated state
        $homeResponse = $this->get('/');
        $homeResponse->assertSee('ĐÃ ĐĂNG NHẬP THÀNH CÔNG');
        $homeResponse->assertSee('Nguyễn Văn Test');
    }

    public function test_users_can_authenticate_using_login_screen(): void
    {
        $user = User::factory()->create([
            'email' => 'loginuser@example.com',
            'password' => 'password123',
            'is_active' => true,
        ]);

        $response = $this->post('/login', [
            'email' => 'loginuser@example.com',
            'password' => 'password123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('home'));
    }

    public function test_users_cannot_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create([
            'email' => 'wrongpass@example.com',
            'password' => 'correctpassword',
        ]);

        $this->post('/login', [
            'email' => 'wrongpass@example.com',
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect(route('home'));
    }
}
