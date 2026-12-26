<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsRecruitmentData;
use Tests\TestCase;

/** M3 — Hồ sơ cá nhân theo vai trò và nhãn trạng thái hồ sơ ứng tuyển. */
class ProfileUpdateTest extends TestCase
{
    use BuildsRecruitmentData, RefreshDatabase;

    public function test_sub_accounts_change_only_their_own_name(): void
    {
        $company = $this->makeCompany();
        $university = $this->makeUniversity();
        $payload = ['name' => 'Tên mới', 'org_name' => 'BỊ ĐỔI', 'address' => '', 'description' => ''];

        foreach ([$this->makeHiring($company), $this->makeAcademicAffair($university)] as $user) {
            $this->actingAs($user)->get(route('profile.show'))->assertOk()->assertDontSee('name="org_name"', false);
            $this->actingAs($user)->put(route('profile.update'), $payload)->assertSessionHas('success');
            $this->assertSame('Tên mới', $user->fresh()->name);
        }

        $this->assertSame(['Công ty A', 'Hà Nội', 'Mô tả gốc'], array_values($company->fresh()->only('company_name', 'address', 'description')));
        $this->assertSame(['Trường A', 'Hà Nội', 'Mô tả gốc'], array_values($university->fresh()->only('university_name', 'address', 'description')));
    }

    public function test_owner_can_update_the_organisation_but_not_blank_its_name(): void
    {
        $company = $this->makeCompany();

        $this->actingAs($company->user)->put(route('profile.update'), ['name' => 'Chủ', 'org_name' => ''])->assertSessionHasErrors('org_name');
        $this->put(route('profile.update'), ['name' => 'Chủ', 'org_name' => 'Tên mới', 'address' => 'Huế', 'description' => 'Mới'])
            ->assertSessionHas('success');

        $this->assertSame('Tên mới', $company->fresh()->company_name);
    }

    public function test_student_profile_input_is_validated(): void
    {
        $student = $this->makeStudent();
        $valid = ['name' => 'SV', 'university_id' => $student->university_id, 'major_id' => $student->major_id, 'student_code' => 'SV9', 'gpa' => '3.2'];

        $this->actingAs($student->user);
        $this->put(route('profile.update'), ['major_id' => 99999] + $valid)->assertSessionHasErrors('major_id');
        $this->put(route('profile.update'), ['gpa' => 9] + $valid)->assertSessionHasErrors('gpa');
        $this->put(route('profile.update'), ['student_code' => ''] + $valid)->assertSessionHasErrors('student_code');
        $this->put(route('profile.update'), $valid)->assertSessionHasNoErrors();
        $this->assertSame('SV9', $student->fresh()->student_code);
    }

    public function test_reviewed_application_is_not_shown_as_rejected(): void
    {
        $company = $this->makeCompany();
        $student = $this->makeStudent();
        $application = $this->makeApplication($this->makeJob($company), $student, ['status' => 'reviewed']);
        $badge = '<span class="badge bg-info text-dark">Đã xem</span>';

        $this->actingAs($student->user)->get(route('dashboard'))->assertSee($badge, false)->assertDontSee('Từ chối');
        $this->actingAs($company->user)->get(route('dashboard'))->assertSee($badge, false);
        $this->get(route('company.applications.index'))->assertSee($badge, false);
        $this->get(route('company.applications.show', $application))->assertSee('Đã xem');
    }
}
