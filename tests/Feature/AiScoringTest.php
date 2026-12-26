<?php

namespace Tests\Feature;

use App\Mail\NewApplicantMail;
use App\Models\Application;
use App\Services\ApplicationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\BuildsRecruitmentData;
use Tests\TestCase;

/** M6 — Dữ liệu gửi sang AI đã che định danh; kết quả sai định dạng không thành điểm. */
class AiScoringTest extends TestCase
{
    use BuildsRecruitmentData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.openai.key' => 'test-key', 'services.openai.base' => 'https://ai.test/v1']);
        Http::preventStrayRequests();
    }

    private function reply(string $content): array
    {
        return ['choices' => [['message' => ['content' => $content]]]];
    }

    private function applyOnce(array $resume = []): Application
    {
        $student = $this->makeStudent(['name' => 'Nguyễn Văn Bình']);
        $student->update(['student_code' => '2121059999']);

        return app(ApplicationService::class)
            ->apply($student->fresh(), $this->makeJob($this->makeCompany()), $this->makeResume($student, $resume))->fresh();
    }

    public function test_valid_result_is_saved_and_identifiers_are_not_sent(): void
    {
        Http::fake(['ai.test/*' => Http::response($this->reply('{"score": 85, "review": "Phù hợp."}'))]);

        $application = $this->applyOnce(['content' => 'Nguyễn Văn Bình NGUYEN VAN BINH MSV 2121059999 binh.nv@example.com 0912 345 678 +84 912.345.678 Kỹ năng Laravel']);

        $this->assertSame(85, (int) $application->ai_score);
        $this->assertSame('Phù hợp.', $application->ai_review);
        Http::assertSentCount(1);
        Http::assertSent(function ($request) {
            $prompt = $request['messages'][1]['content'];
            foreach (['Nguyễn Văn Bình', 'NGUYEN VAN BINH', '2121059999', 'binh.nv@example.com', '345 678', '345.678'] as $secret) {
                $this->assertStringNotContainsString($secret, $prompt);
            }
            $this->assertStringContainsString('Laravel', $prompt);

            return true;
        });
    }

    public static function invalidReplies(): array
    {
        return [
            'điểm vượt thang' => ['{"score": 150, "review": "x"}'],
            'điểm âm' => ['{"score": -1, "review": "x"}'],
            'điểm không phải số' => ['{"score": "cao", "review": "x"}'],
            'thiếu nhận xét' => ['{"score": 50}'],
            'không phải JSON' => ['Ứng viên tốt'],
            'JSON không phải đối tượng' => ['42'],
        ];
    }

    #[DataProvider('invalidReplies')]
    public function test_invalid_result_leaves_the_score_empty(string $content): void
    {
        Http::fake(['ai.test/*' => Http::response($this->reply($content))]);

        $application = $this->applyOnce();

        $this->assertNull($application->ai_score);
        $this->assertStringContainsString('Chưa có đánh giá', $application->ai_review);
    }

    public function test_service_error_and_timeout_do_not_lose_the_application(): void
    {
        Http::fakeSequence('ai.test/*')->push([], 500)->whenEmpty(fn () => throw new ConnectionException('timeout'));

        foreach ([1, 2] as $ignored) {
            $application = $this->applyOnce();
            $this->assertSame('pending', $application->status);
            $this->assertNull($application->ai_score);
        }
    }

    public function test_zero_is_a_real_score_and_every_screen_carries_the_disclaimer(): void
    {
        Http::fake(['ai.test/*' => Http::response($this->reply('{"score": 0, "review": "Không liên quan."}'))]);
        $application = $this->applyOnce();
        $label = 'Điểm do AI gợi ý — chưa được kiểm chứng';

        $this->actingAs($application->job->company->user)->get(route('company.applications.index'))
            ->assertSee($label)->assertDontSee('Chưa phân tích');
        $this->get(route('company.applications.show', $application))->assertSee($label);
        $this->actingAs($application->student->user)->get(route('jobs.show', $application->job_id))->assertSee($label);
        $this->assertStringContainsString($label, (new NewApplicantMail($application))->render());
    }

    /** N6 — Hết hạn mức ngày thì vẫn nhận hồ sơ nhưng không gọi AI nữa; hôm sau gọi lại được. */
    public function test_daily_limit_stops_ai_calls_but_not_applications(): void
    {
        config(['recruitment.max_daily_ai_calls' => 2]);
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-09-10 03:00', 'UTC'));
        Http::fake(['ai.test/*' => Http::response($this->reply('{"score": 70, "review": "ok"}'))]);
        $student = $this->makeStudent();
        $resume = $this->makeResume($student);
        $company = $this->makeCompany();
        $apply = fn () => app(ApplicationService::class)->apply($student, $this->makeJob($company), $resume)->fresh();

        $this->assertNotNull($apply()->ai_score);
        $this->assertNotNull($apply()->ai_score);
        $third = $apply();

        $this->assertNull($third->ai_score);
        $this->assertStringContainsString('hạn mức chấm điểm AI', $third->ai_review);
        Http::assertSentCount(2);

        // Sinh viên khác có hạn mức riêng.
        $this->assertNotNull($this->applyOnce()->ai_score);

        $this->travel(1)->days();
        $this->assertNotNull($apply()->ai_score);
    }

    public function test_token_usage_is_logged_without_cv_content(): void
    {
        \Illuminate\Support\Facades\Log::spy();
        Http::fake(['ai.test/*' => Http::response($this->reply('{"score": 70, "review": "ok"}') + ['usage' => ['prompt_tokens' => 321, 'completion_tokens' => 45]])]);

        $this->applyOnce(['content' => 'BI-MAT']);

        \Illuminate\Support\Facades\Log::shouldHaveReceived('info')->withArgs(
            fn ($message, $context = []) => ($context['prompt_tokens'] ?? null) === 321
                && $context['completion_tokens'] === 45
                && ! str_contains(json_encode($context), 'BI-MAT')
        );
    }
}
