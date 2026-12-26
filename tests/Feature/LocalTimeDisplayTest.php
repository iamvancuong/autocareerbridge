<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\ApplicationDecision;
use App\Models\Collaboration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\BuildsRecruitmentData;
use Tests\TestCase;

/** Cơ sở dữ liệu lưu giờ UTC nhưng người dùng phải thấy ngày giờ Việt Nam. */
class LocalTimeDisplayTest extends TestCase
{
    use BuildsRecruitmentData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // 18:30 ngày 10/09 giờ UTC là 01:30 ngày 11/09 tại Việt Nam.
        $this->travelTo(Carbon::parse('2026-09-10 18:30:00', 'UTC'));
    }

    public function test_decision_log_shows_vietnam_time(): void
    {
        $company = $this->makeCompany();
        $application = $this->makeApplication($this->makeJob($company), $this->makeStudent());

        $this->actingAs($company->user)
            ->put(route('company.applications.update', $application), ['status' => 'accepted'])
            ->assertSessionHasNoErrors();

        $this->assertSame('2026-09-10 18:30:00', ApplicationDecision::sole()->getRawOriginal('created_at'));
        $this->get(route('company.applications.show', $application))
            ->assertSee('01:30:00 11/09/2026')
            ->assertDontSee('18:30:00 10/09/2026');
    }

    public function test_dates_on_other_screens_use_the_vietnam_day(): void
    {
        $company = $this->makeCompany();
        $student = $this->makeStudent();
        $this->makeResume($student);
        $job = $this->makeJob($company);
        $this->makeApplication($job, $student);
        $this->makeJob($company, ['is_approved' => false]);
        Collaboration::create(['company_id' => $company->id, 'university_id' => $student->university_id, 'status' => 'pending', 'initiated_by' => 'company']);

        $screens = [
            [$student->user, ['dashboard', 'student.resumes.index']],
            [$company->user, ['dashboard', 'company.applications.index', 'collaborations.index']],
            [$student->university->user, ['dashboard']],
            [$this->makeUser('admin'), ['admin.jobs.index']],
        ];

        foreach ($screens as [$user, $routes]) {
            foreach ($routes as $route) {
                $this->actingAs($user)->get(route($route))->assertOk()
                    ->assertSee('11/09/2026')->assertDontSee('10/09/2026');
            }
        }
        $this->actingAs($student->user)->get(route('jobs.show', $job))
            ->assertSee('vào ngày 11/09/2026');
    }

    public function test_resend_date_after_rejection_uses_the_vietnam_day(): void
    {
        $company = $this->makeCompany();
        $university = $this->makeUniversity();
        Collaboration::create(['company_id' => $company->id, 'university_id' => $university->id, 'status' => 'rejected', 'initiated_by' => 'company']);

        $this->actingAs($company->user)->get(route('universities.index'))->assertSee('11/10/2026');
        $this->post(route('collaborations.store'), ['university_id' => $university->id])
            ->assertSessionHas('error', fn ($message) => str_contains($message, '11/10/2026'));
    }

    /** Hạn nộp là ngày thuần, không phải thời điểm, nên không được dịch múi giờ. */
    public function test_deadline_is_not_shifted(): void
    {
        $job = $this->makeJob($this->makeCompany(), ['expires_at' => '2026-09-20']);

        $this->get(route('jobs.show', $job))->assertSee('20/09/2026');
    }

    public function test_company_report_groups_applications_by_vietnam_day(): void
    {
        $company = $this->makeCompany();
        $job = $this->makeJob($company);
        $submit = function (string $utc) use ($job) {
            $application = $this->makeApplication($job, $this->makeStudent());
            Application::whereKey($application->id)->update(['created_at' => $utc]);
        };
        $submit('2026-08-12 16:59:59'); // 23:59 ngày 12/08, ngoài khoảng 30 ngày
        $submit('2026-08-12 17:00:00'); // 00:00 ngày 13/08, ngày đầu tiên
        $submit('2026-09-10 16:59:59'); // 23:59 ngày 10/09
        $submit('2026-09-10 17:00:00'); // 00:00 ngày 11/09
        $submit('2026-09-10 18:00:00'); // 01:00 ngày 11/09

        $response = $this->actingAs($company->user)->get(route('company.reports.index'))->assertOk();

        $byDay = array_combine($response->viewData('labels'), $response->viewData('trendData'));
        $this->assertCount(30, $byDay);
        $this->assertSame(['13/08' => 1, '10/09' => 1, '11/09' => 2], array_filter($byDay));
    }
}
