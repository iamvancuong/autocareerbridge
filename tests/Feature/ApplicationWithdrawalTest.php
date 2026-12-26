<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Notification;
use App\Services\ApplicationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsRecruitmentData;
use Tests\TestCase;

/** N5 — Sinh viên rút hồ sơ đang chờ. */
class ApplicationWithdrawalTest extends TestCase
{
    use BuildsRecruitmentData, RefreshDatabase;

    public function test_withdrawing_frees_the_quota_and_closes_company_access(): void
    {
        Storage::fake('local');
        $company = $this->makeCompany();
        $student = $this->makeStudent();
        $resume = $this->makeResume($student);
        Storage::disk('local')->put($resume->file_path, 'x');
        $job = $this->makeJob($company);
        $application = $this->makeApplication($job, $student, ['resume_id' => $resume->id]);
        $service = app(ApplicationService::class);
        $this->assertSame(1, $service->pendingCount($student));

        $this->actingAs($student->user)->get(route('dashboard'))->assertSee('Rút hồ sơ');
        $this->put(route('student.applications.withdraw', $application))->assertSessionHas('success');

        $this->assertNotNull($application->fresh()->withdrawn_at);
        $this->assertSame(0, $service->pendingCount($student));
        $this->assertSame($company->user_id, Notification::where('title', 'Ứng viên đã rút hồ sơ')->sole()->user_id);
        $this->get(route('dashboard'))->assertSee('Đã rút');

        // Không nộp lại được vào cùng tin.
        $this->post(route('jobs.apply', $job), ['consent' => '1'])->assertSessionHas('error');
        $this->assertSame(1, Application::count());

        $this->actingAs($company->user)->get(route('company.applications.index'))->assertDontSee($student->user->name);
        $this->get(route('resumes.file', $resume))->assertForbidden();
        $this->get(route('company.applications.show', $application))->assertRedirect(route('company.applications.index'));
        $this->put(route('company.applications.update', $application), ['status' => 'accepted'])->assertSessionHas('error');
        $this->assertSame('pending', $application->fresh()->status);
    }

    public function test_only_the_owner_can_withdraw_and_only_while_pending(): void
    {
        $student = $this->makeStudent();
        $job = $this->makeJob($this->makeCompany());
        $application = $this->makeApplication($job, $student);

        $this->actingAs($this->makeStudent()->user)->put(route('student.applications.withdraw', $application))->assertForbidden();

        foreach (['reviewed', 'accepted', 'rejected'] as $status) {
            $application->update(['status' => $status]);
            $this->actingAs($student->user)->put(route('student.applications.withdraw', $application))->assertSessionHas('error');
        }
        $this->assertNull($application->fresh()->withdrawn_at);
    }

    public function test_withdrawn_applications_are_left_out_of_reports(): void
    {
        $company = $this->makeCompany();
        $student = $this->makeStudent();
        $this->makeApplication($this->makeJob($company), $student, ['withdrawn_at' => now()]);
        $this->makeApplication($this->makeJob($company), $student);

        $report = $this->actingAs($company->user)->get(route('company.reports.index'))->assertOk();
        $this->assertSame([1, 0, 0, 0], $report->viewData('statusData'));
        $this->assertSame(1, array_sum($report->viewData('trendData')));
        $this->assertSame(1, array_sum($report->viewData('jobData')));
        $this->assertSame(1, $this->actingAs($student->university->user)->get(route('university.reports.index'))->assertOk()->viewData('totalApplications'));
    }
}
