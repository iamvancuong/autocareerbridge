<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\BuildsRecruitmentData;
use Tests\TestCase;

/** Đăng ký tài khoản (FR-01) và quy tắc tổ chức phải được duyệt mới dùng được (BR-01). */
class AccountRegistrationTest extends TestCase
{
    use BuildsRecruitmentData, RefreshDatabase;

    /** Mật khẩu dài đúng 8 ký tự, mức tối thiểu được chấp nhận. */
    private const PASSWORD = 'matkhau8';

    private function register(string $role, array $override = [])
    {
        return $this->post(route('register.post'), $override + [
            'name' => 'Tên đăng ký',
            'email' => "{$role}@example.com",
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
            'role' => $role,
        ]);
    }

    private function login(string $email)
    {
        return $this->post(route('login.post'), ['email' => $email, 'password' => self::PASSWORD]);
    }

    public function test_student_is_active_and_logged_in_right_after_registering(): void
    {
        $this->register('student')->assertRedirect(route('dashboard'));

        $user = User::where('email', 'student@example.com')->firstOrFail();
        $this->assertTrue($user->is_active);
        $this->assertSame('student', $user->role);
        $this->assertNotNull($user->student, 'Phải tạo kèm hồ sơ sinh viên.');
        $this->assertAuthenticatedAs($user);
    }

    public function test_password_is_stored_as_a_hash(): void
    {
        $this->register('student');

        $stored = User::where('email', 'student@example.com')->firstOrFail()->password;
        $this->assertNotSame(self::PASSWORD, $stored);
        $this->assertTrue(Hash::check(self::PASSWORD, $stored));
    }

    public function test_company_waits_for_approval_after_registering(): void
    {
        // is_active gửi kèm phải bị bỏ qua, nếu không tổ chức tự duyệt được mình.
        $this->register('company', ['is_active' => 1])->assertRedirect(route('login'));

        $user = User::where('email', 'company@example.com')->firstOrFail();
        $this->assertGuest();
        $this->assertFalse($user->is_active);
        $this->assertSame('Tên đăng ký', $user->company->company_name);
        $this->assertPendingQueueContains($user);
    }

    public function test_university_waits_for_approval_after_registering(): void
    {
        $this->register('university', ['is_active' => 1])->assertRedirect(route('login'));

        $user = User::where('email', 'university@example.com')->firstOrFail();
        $this->assertGuest();
        $this->assertFalse($user->is_active);
        $this->assertSame('Tên đăng ký', $user->university->university_name);
        $this->assertPendingQueueContains($user);
    }

    public function test_visitor_cannot_register_a_privileged_role(): void
    {
        foreach (['admin', 'hiring', 'academic_affairs'] as $role) {
            $this->register($role)->assertSessionHasErrors('role');
        }

        $this->assertSame(0, User::count());
    }

    public function test_invalid_registration_is_rejected(): void
    {
        $this->makeUser('student', ['email' => 'da-co@example.com']);

        $this->register('student', ['email' => 'da-co@example.com'])->assertSessionHasErrors('email');
        $this->register('student', ['email' => 'khong-hop-le'])->assertSessionHasErrors('email');
        $this->register('student', ['password' => 'matkhau', 'password_confirmation' => 'matkhau'])
            ->assertSessionHasErrors('password');
        $this->register('student', ['password_confirmation' => 'khac-hoan-toan'])
            ->assertSessionHasErrors('password');

        $this->assertSame(1, User::count(), 'Không được tạo tài khoản khi dữ liệu không hợp lệ.');
        $this->assertGuest();
    }

    public function test_pending_organisation_cannot_log_in_until_approved(): void
    {
        $admin = $this->makeUser('admin');

        foreach (['company', 'university'] as $role) {
            $this->register($role);
            $user = User::where('email', "{$role}@example.com")->firstOrFail();

            $this->login($user->email)
                ->assertSessionHas('error', 'Tài khoản của bạn đang chờ Admin phê duyệt.');
            $this->assertGuest();
            $this->get(route('dashboard'))->assertRedirect(route('login'));

            $this->actingAs($admin)->post(route('admin.users.approve', $user));
            $this->post(route('logout'));

            $this->login($user->email)->assertRedirect(route('dashboard'));
            $this->assertAuthenticatedAs($user);
            $this->post(route('logout'));
        }
    }

    public function test_rejected_organisation_cannot_log_in(): void
    {
        $this->register('company');
        $user = User::where('email', 'company@example.com')->firstOrFail();

        $this->actingAs($this->makeUser('admin'))->post(route('admin.users.reject', $user));
        $this->post(route('logout'));

        $this->login($user->email)->assertSessionHas('error');
        $this->assertGuest();
    }

    private function assertPendingQueueContains(User $user): void
    {
        $pending = $this->actingAs($this->makeUser('admin'))
            ->get(route('admin.users.index'))
            ->assertOk()
            ->viewData('pendingUsers');

        $this->assertTrue($pending->contains('id', $user->id), 'Tài khoản mới phải nằm trong hàng chờ duyệt.');
    }
}
