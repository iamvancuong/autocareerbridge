<?php

namespace Tests\Feature;

use App\Models\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsRecruitmentData;
use Tests\TestCase;

/** M1 — Tin chưa được duyệt không được lộ ra và không nhận hồ sơ. */
class JobVisibilityTest extends TestCase
{
    use BuildsRecruitmentData, RefreshDatabase;

    public function test_unapproved_job_is_hidden_from_guests_and_unrelated_users(): void
    {
        $job = $this->makeJob($this->makeCompany(), ['is_approved' => false]);

        $this->get(route('jobs.show', $job))->assertNotFound();
        $this->actingAs($this->makeStudent()->user)->get(route('jobs.show', $job))->assertNotFound();
        $this->actingAs($this->makeCompany('Công ty B')->user)->get(route('jobs.show', $job))->assertNotFound();
        $this->actingAs($this->makeUniversity()->user)->get(route('jobs.show', $job))->assertNotFound();
    }

    public function test_admin_owner_and_existing_applicant_can_still_open_an_unapproved_job(): void
    {
        $company = $this->makeCompany();
        $job = $this->makeJob($company, ['is_approved' => false]);
        $student = $this->makeStudent();
        $this->makeApplication($job, $student);

        foreach ([$this->makeUser('admin'), $company->user, $this->makeHiring($company), $student->user] as $user) {
            $this->actingAs($user)->get(route('jobs.show', $job))->assertOk();
        }
    }

    public function test_student_cannot_apply_to_an_unapproved_job(): void
    {
        $job = $this->makeJob($this->makeCompany(), ['is_approved' => false]);
        $student = $this->makeStudent();
        $this->makeResume($student);

        $this->actingAs($student->user)
            ->post(route('jobs.apply', $job), ['consent' => '1'])
            ->assertSessionHas('error');

        $this->assertSame(0, Application::count());
    }

    public function test_job_becomes_public_only_after_admin_approval_and_is_hidden_again_when_edited(): void
    {
        $company = $this->makeCompany();
        $this->actingAs($company->user)->post(route('company.jobs.store'), $form = [
            'title' => 'Tin mới', 'major_id' => $this->major()->id,
            'description' => 'Mô tả', 'requirements' => 'Yêu cầu',
        ])->assertRedirect();
        $job = $company->jobs()->firstOrFail();

        $this->get(route('jobs.index'))->assertDontSee('Tin mới');

        $admin = $this->makeUser('admin');
        $this->actingAs($admin)->get(route('admin.jobs.index'))->assertSee(route('jobs.show', $job));
        $this->actingAs($admin)->post(route('admin.jobs.approve', $job))->assertRedirect();
        $this->assertTrue($job->fresh()->is_approved);
        $this->get(route('jobs.index'))->assertSee('Tin mới');

        $this->actingAs($company->user)->put(route('company.jobs.update', $job), $form)->assertRedirect();
        $this->assertFalse($job->fresh()->is_approved);
    }
}
