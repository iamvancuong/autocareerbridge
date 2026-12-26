<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsRecruitmentData;
use Tests\TestCase;

/** N3 — Gỡ tin không làm mất hồ sơ đã nhận. */
class RemovedJobTest extends TestCase
{
    use BuildsRecruitmentData, RefreshDatabase;

    public function test_applications_of_a_removed_job_can_still_be_decided(): void
    {
        $company = $this->makeCompany();
        $student = $this->makeStudent();
        $job = $this->makeJob($company, ['title' => 'Tin sắp gỡ']);
        $application = $this->makeApplication($job, $student);

        $this->actingAs($company->user)->delete(route('company.jobs.destroy', $job))->assertRedirect();

        $this->get(route('company.applications.index'))->assertSee('Tin sắp gỡ')->assertSee('Tin đã gỡ');
        $this->get(route('company.applications.show', $application))->assertOk();
        $this->put(route('company.applications.update', $application), ['status' => 'rejected'])->assertSessionHas('success');
        $this->assertSame('rejected', $application->fresh()->status);

        $this->get(route('jobs.index'))->assertDontSee('Tin sắp gỡ');
        $this->actingAs($student->user)->get(route('dashboard'))->assertOk()
            ->assertSee('tin đã bị gỡ')->assertDontSee(route('jobs.show', $job));
    }

    public function test_company_job_detail_address_no_longer_crashes(): void
    {
        $company = $this->makeCompany();

        $this->actingAs($company->user)->get('/company/jobs/' . $this->makeJob($company)->id)->assertStatus(405);
    }
}
