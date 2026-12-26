<?php

namespace Tests\Feature;

use App\Models\ApplicationDecision;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsRecruitmentData;
use Tests\TestCase;

/** M7 — Doanh nghiệp không chạm được vào hồ sơ và tin của doanh nghiệp khác. */
class CompanyApplicationAccessTest extends TestCase
{
    use BuildsRecruitmentData, RefreshDatabase;

    public function test_another_company_cannot_read_or_decide(): void
    {
        $company = $this->makeCompany();
        $job = $this->makeJob($company);
        $application = $this->makeApplication($job, $this->makeStudent());
        $other = $this->makeCompany('Khác');

        foreach ([$other->user, $this->makeHiring($other)] as $user) {
            $this->actingAs($user);
            $this->get(route('company.applications.show', $application))->assertForbidden();
            $this->put(route('company.applications.update', $application), ['status' => 'accepted'])->assertForbidden();
            $this->get(route('company.applications.index'))->assertDontSee($job->title);
            $this->delete(route('company.jobs.destroy', $job))->assertForbidden();
        }
        $this->assertSame('pending', $application->fresh()->status);
    }

    public function test_hiring_staff_decision_is_recorded(): void
    {
        $company = $this->makeCompany();
        $hiring = $this->makeHiring($company);
        $application = $this->makeApplication($this->makeJob($company), $this->makeStudent());

        $this->actingAs($hiring)->put(route('company.applications.update', $application), ['status' => 'accepted', 'hr_feedback' => 'Tốt'])
            ->assertSessionHas('success');

        $this->assertSame('accepted', $application->fresh()->status);
        $this->assertSame($hiring->id, ApplicationDecision::sole()->user_id);
    }

    public function test_other_roles_cannot_reach_admin_or_company_areas(): void
    {
        $job = $this->makeJob($this->makeCompany(), ['is_approved' => false]);
        $student = $this->makeStudent()->user;

        foreach ([$student, $job->company->user] as $user) {
            $this->assertNotSame(200, $this->actingAs($user)->post(route('admin.jobs.approve', $job))->getStatusCode());
        }
        $this->assertFalse($job->fresh()->is_approved);
        $this->assertNotSame(200, $this->actingAs($student)->get(route('company.applications.index'))->getStatusCode());
    }
}
