<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsRecruitmentData;
use Tests\TestCase;

/** N1 — Chặn dò mật khẩu mà không khóa nhầm người khác cùng mạng. */
class LoginThrottleTest extends TestCase
{
    use BuildsRecruitmentData, RefreshDatabase;

    private function attempt(string $email, string $password)
    {
        return $this->post(route('login.post'), compact('email', 'password'));
    }

    public function test_sixth_attempt_is_blocked_even_with_the_right_password_until_the_wait_ends(): void
    {
        $user = $this->makeUser('student');
        for ($i = 0; $i < 5; $i++) {
            $this->attempt($user->email, 'sai');
        }

        $this->attempt(strtoupper($user->email), 'password')->assertSessionHas('error', fn ($m) => str_contains($m, 'quá nhiều lần'));
        $this->assertGuest();

        // Tài khoản khác cùng IP không bị ảnh hưởng.
        $other = $this->makeUser('student');
        $this->attempt($other->email, 'password');
        $this->assertAuthenticatedAs($other);
        $this->post(route('logout'));

        $this->travel(61)->seconds();
        $this->attempt($user->email, 'password');
        $this->assertAuthenticatedAs($user);
    }

    public function test_successful_login_resets_the_counter(): void
    {
        $user = $this->makeUser('student');
        foreach ([1, 2] as $round) {
            for ($i = 0; $i < 4; $i++) {
                $this->attempt($user->email, 'sai');
            }
            $this->attempt($user->email, 'password');
            $this->assertAuthenticatedAs($user);
            $this->post(route('logout'));
        }
    }
}
