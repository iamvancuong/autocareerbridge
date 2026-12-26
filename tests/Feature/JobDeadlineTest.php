<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Job;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\BuildsRecruitmentData;
use Tests\TestCase;

/** N4 — Hạn nộp hồ sơ. */
class JobDeadlineTest extends TestCase
{
    use BuildsRecruitmentData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.openai.key' => null]);
    }

    public function test_expired_job_leaves_the_lists_and_rejects_applications(): void
    {
        $company = $this->makeCompany();
        $expired = $this->makeJob($company, ['title' => 'Tin quá hạn', 'expires_at' => Carbon::parse(Job::today())->subDay()]);
        $this->makeJob($company, ['title' => 'Tin không hạn']);
        $student = $this->makeStudent();
        $this->makeResume($student);

        $this->get(route('jobs.index'))->assertDontSee('Tin quá hạn')->assertSee('Tin không hạn');
        $this->get(route('home'))->assertDontSee('Tin quá hạn');
        $this->actingAs($student->user)->get(route('dashboard'))->assertDontSee('Tin quá hạn');
        $this->get(route('jobs.show', $expired))->assertOk()->assertSee('Tin đã hết hạn nộp hồ sơ');
        $this->post(route('jobs.apply', $expired), ['consent' => '1'])->assertSessionHas('error');
        $this->assertSame(0, Application::count());

        $this->actingAs($company->user)->get(route('company.jobs.index'))->assertSee('Hết hạn');
    }

    public function test_deadline_day_is_counted_in_vietnam_time(): void
    {
        $job = $this->makeJob($this->makeCompany(), ['expires_at' => '2026-09-10']);
        $student = $this->makeStudent();
        $this->makeResume($student);

        // 23:30 ngày 10/9 giờ Việt Nam: vẫn còn hạn.
        $this->travelTo(Carbon::parse('2026-09-10 16:30', 'UTC'));
        $this->assertFalse($job->isExpired());
        $this->assertSame(1, Job::open()->count());

        // 00:30 ngày 11/9 giờ Việt Nam (vẫn là ngày 10/9 theo UTC): đã hết hạn.
        $this->travelTo(Carbon::parse('2026-09-10 17:30', 'UTC'));
        $this->assertTrue($job->isExpired());
        $this->assertSame(0, Job::open()->count());

        $this->travelTo(Carbon::parse('2026-09-10 16:30', 'UTC'));
        $this->actingAs($student->user)->post(route('jobs.apply', $job), ['consent' => '1'])->assertSessionHas('success');
    }

    public function test_company_sets_the_deadline_and_past_dates_are_refused(): void
    {
        $company = $this->makeCompany();
        $form = ['title' => 'Tin', 'major_id' => $this->major()->id, 'description' => 'a', 'requirements' => 'b'];
        $future = Carbon::parse(Job::today())->addWeek()->toDateString();
        $past = Carbon::parse(Job::today())->subDay()->toDateString();

        $this->actingAs($company->user);
        $this->post(route('company.jobs.store'), $form + ['expires_at' => $past])->assertSessionHasErrors('expires_at');
        $this->post(route('company.jobs.store'), $form + ['expires_at' => $future])->assertSessionHasNoErrors();
        $job = Job::sole();
        $this->assertSame($future, $job->expires_at->toDateString());
        $this->get(route('company.jobs.edit', $job))->assertSee('value="' . $future . '"', false);

        // Tin đã quá hạn vẫn sửa được nội dung khác, nhưng không đặt được một ngày quá khứ mới.
        $job->update(['expires_at' => $past]);
        $older = Carbon::parse($past)->subDay()->toDateString();
        $this->put(route('company.jobs.update', $job), $form + ['expires_at' => $past])->assertSessionHasNoErrors();
        $this->put(route('company.jobs.update', $job), $form + ['expires_at' => $older])->assertSessionHasErrors('expires_at');
        $this->put(route('company.jobs.update', $job), $form + ['expires_at' => ''])->assertSessionHasNoErrors();
        $this->assertNull($job->fresh()->expires_at);
    }
}
