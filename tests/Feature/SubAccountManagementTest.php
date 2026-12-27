<?php

namespace Tests\Feature;

use App\Models\AcademicAffair;
use App\Models\Hiring;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsRecruitmentData;
use Tests\TestCase;

/** Tài khoản chủ quản lý nhân viên tuyển dụng, giáo vụ của tổ chức mình (FR-04). */
class SubAccountManagementTest extends TestCase
{
    use BuildsRecruitmentData, RefreshDatabase;

    private function payload(array $override = []): array
    {
        return $override + [
            'name' => 'Nhân viên mới',
            'email' => 'nhanvien@example.com',
            'password' => 'matkhau123',
            'position' => 'Tuyển dụng',
            'department' => 'Phòng Đào tạo',
        ];
    }

    private function login(string $email)
    {
        return $this->post(route('login.post'), ['email' => $email, 'password' => 'matkhau123']);
    }

    public function test_company_owner_creates_a_recruiter_for_its_own_company(): void
    {
        $company = $this->makeCompany();
        $other = $this->makeCompany('Công ty B');

        // company_id gửi kèm phải bị bỏ qua.
        $this->actingAs($company->user)
            ->post(route('company.hirings.store'), $this->payload(['company_id' => $other->id]))
            ->assertSessionHas('success');

        $user = User::where('email', 'nhanvien@example.com')->firstOrFail();
        $this->assertSame('hiring', $user->role);
        $this->assertSame($company->id, $user->active_company->id);

        $this->post(route('logout'));
        $this->login($user->email)->assertRedirect(route('dashboard'));
        $this->get(route('company.applications.index'))->assertOk();
    }

    public function test_university_owner_creates_an_academic_officer_for_its_own_university(): void
    {
        $university = $this->makeUniversity();
        $other = $this->makeUniversity('Trường B');

        $this->actingAs($university->user)
            ->post(route('university.academic_affairs.store'), $this->payload(['university_id' => $other->id]))
            ->assertSessionHas('success');

        $user = User::where('email', 'nhanvien@example.com')->firstOrFail();
        $this->assertSame('academic_affairs', $user->role);
        $this->assertSame($university->id, $user->active_university->id);

        $this->post(route('logout'));
        $this->login($user->email)->assertRedirect(route('dashboard'));
        $this->get(route('university.students.index'))->assertOk();
    }

    public function test_invalid_sub_account_is_rejected(): void
    {
        $owners = [
            [$this->makeCompany()->user, 'company.hirings.store', 'position'],
            [$this->makeUniversity()->user, 'university.academic_affairs.store', 'department'],
        ];
        $before = User::count();

        foreach ($owners as [$owner, $route, $jobField]) {
            $this->actingAs($owner);
            $this->post(route($route), $this->payload(['email' => $owner->email]))->assertSessionHasErrors('email');
            $this->post(route($route), $this->payload(['password' => '']))->assertSessionHasErrors('password');
            $this->post(route($route), $this->payload([$jobField => '']))->assertSessionHasErrors($jobField);
        }

        $this->assertSame($before, User::count());
    }

    public function test_sub_accounts_cannot_manage_other_sub_accounts(): void
    {
        $company = $this->makeCompany();
        $university = $this->makeUniversity();
        $this->makeHiring($company);
        $this->makeAcademicAffair($university);
        $hiring = Hiring::firstOrFail();
        $officer = AcademicAffair::firstOrFail();

        $this->actingAs($this->makeHiring($company));
        $this->get(route('company.hirings.index'))->assertForbidden();
        $this->post(route('company.hirings.store'), $this->payload())->assertForbidden();
        $this->delete(route('company.hirings.destroy', $hiring))->assertForbidden();

        $this->actingAs($this->makeAcademicAffair($university));
        $this->get(route('university.academic_affairs.index'))->assertForbidden();
        $this->post(route('university.academic_affairs.store'), $this->payload())->assertForbidden();
        $this->delete(route('university.academic_affairs.destroy', $officer))->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'nhanvien@example.com']);
        $this->assertNotSoftDeleted($hiring->user);
        $this->assertNotSoftDeleted($officer->user);
    }

    public function test_owner_sees_and_deletes_only_its_own_sub_accounts(): void
    {
        $this->makeHiring($this->makeCompany('Công ty B'));
        $this->makeAcademicAffair($this->makeUniversity('Trường B'));
        $hiring = Hiring::firstOrFail();
        $officer = AcademicAffair::firstOrFail();

        $company = $this->makeCompany();
        $mine = $this->makeHiring($company);
        $this->actingAs($company->user)->delete(route('company.hirings.destroy', $hiring))->assertForbidden();
        $listed = $this->get(route('company.hirings.index'))->assertOk()->viewData('hirings');
        $this->assertSame([$mine->id], $listed->pluck('user_id')->all());

        $university = $this->makeUniversity();
        $mine = $this->makeAcademicAffair($university);
        $this->actingAs($university->user)
            ->delete(route('university.academic_affairs.destroy', $officer))->assertForbidden();
        $listed = $this->get(route('university.academic_affairs.index'))->assertOk()->viewData('staff');
        $this->assertSame([$mine->id], $listed->pluck('user_id')->all());

        $this->assertNotSoftDeleted($hiring->user);
        $this->assertNotSoftDeleted($officer->user);
    }

    public function test_deleted_sub_account_can_no_longer_log_in(): void
    {
        $company = $this->makeCompany();
        $university = $this->makeUniversity();
        $recruiter = $this->makeHiring($company);
        $officer = $this->makeAcademicAffair($university);
        foreach ([$recruiter, $officer] as $user) {
            $user->update(['password' => 'matkhau123']);
        }

        $this->actingAs($company->user)
            ->delete(route('company.hirings.destroy', Hiring::firstOrFail()))->assertSessionHas('success');
        $this->actingAs($university->user)
            ->delete(route('university.academic_affairs.destroy', AcademicAffair::firstOrFail()))->assertSessionHas('success');
        $this->post(route('logout'));

        foreach ([$recruiter, $officer] as $user) {
            $this->assertSoftDeleted($user);
            $this->login($user->email)->assertSessionHas('error');
            $this->assertGuest();
        }
    }

    public function test_sub_account_password_needs_at_least_eight_characters(): void
    {
        $owners = [
            [$this->makeCompany()->user, 'company.hirings.store'],
            [$this->makeUniversity()->user, 'university.academic_affairs.store'],
        ];

        foreach ($owners as $i => [$owner, $route]) {
            $email = "nhanvien{$i}@example.com";
            $this->actingAs($owner);
            $this->post(route($route), $this->payload(['email' => $email, 'password' => '1234567']))
                ->assertSessionHasErrors('password');
            $this->assertDatabaseMissing('users', ['email' => $email]);

            $this->post(route($route), $this->payload(['email' => $email, 'password' => '12345678']))
                ->assertSessionHasNoErrors();
            $this->assertDatabaseHas('users', ['email' => $email]);
        }
    }
}
