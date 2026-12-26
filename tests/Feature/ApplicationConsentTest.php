<?php

namespace Tests\Feature;

use App\Models\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\BuildsRecruitmentData;
use Tests\TestCase;

/** M5 — Không có đồng ý thì không tạo hồ sơ và không gửi gì cho dịch vụ AI. */
class ApplicationConsentTest extends TestCase
{
    use BuildsRecruitmentData, RefreshDatabase;

    public function test_applying_without_consent_creates_nothing_and_calls_nothing(): void
    {
        config(['services.openai.key' => 'test-key']);
        Http::fake();
        $student = $this->makeStudent();
        $this->makeResume($student);
        $job = $this->makeJob($this->makeCompany());

        $this->actingAs($student->user)->get(route('jobs.show', $job))->assertSee('name="consent"', false)->assertSee('bên thứ ba');
        $this->post(route('jobs.apply', $job))->assertSessionHasErrors('consent');

        $this->assertSame(0, Application::count());
        Http::assertNothingSent();
    }

    public function test_consent_time_is_recorded(): void
    {
        config(['services.openai.key' => null]);
        $this->freezeSecond();
        $student = $this->makeStudent();
        $this->makeResume($student);

        $this->actingAs($student->user)
            ->post(route('jobs.apply', $this->makeJob($this->makeCompany())), ['consent' => '1'])->assertSessionHas('success');

        $this->assertTrue(Application::sole()->consented_at->equalTo(now()));
    }

    public function test_student_without_a_cv_cannot_apply(): void
    {
        $this->actingAs($this->makeStudent()->user)
            ->post(route('jobs.apply', $this->makeJob($this->makeCompany())), ['consent' => '1'])->assertSessionHas('error');

        $this->assertSame(0, Application::count());
    }
}
