<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Resume;
use App\Models\Student;
use App\Services\ApplicationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\BuildsRecruitmentData;
use Tests\TestCase;

/**
 * CV không đọc được (Word, PDF ảnh quét, tệp hỏng) vẫn nộp được nhưng không gửi sang AI.
 * Trước đây ghi chú lỗi bị gửi đi như nội dung CV và hồ sơ nhận một điểm vô nghĩa.
 */
class UnreadableCvTest extends TestCase
{
    use BuildsRecruitmentData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Mail::fake();
        config(['services.openai.key' => 'test-key', 'services.openai.base' => 'https://ai.test/v1']);
        Http::preventStrayRequests();
        Http::fake(['ai.test/*' => Http::response(['choices' => [['message' => ['content' => '{"score": 5, "review": "Thiếu thông tin."}']]]])]);
    }

    /** Tệp PDF một trang tối thiểu; chuỗi rỗng cho ra trang không có chữ, như bản quét. */
    private static function pdf(string $text): string
    {
        $stream = $text === '' ? '' : "BT /F1 12 Tf 72 720 Td ({$text}) Tj ET";
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n{$object}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 6\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf."trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
    }

    private function uploadAndApply(Student $student, UploadedFile $file): Application
    {
        $this->actingAs($student->user)
            ->post(route('student.resumes.store'), ['cv_file' => $file, 'is_default' => '1'])
            ->assertSessionHas('success');
        $this->post(route('jobs.apply', $this->makeJob($this->makeCompany())), ['consent' => '1'])
            ->assertSessionHas('success');

        return Application::sole();
    }

    public static function unreadableFiles(): array
    {
        return [
            'tệp Word' => ['cv.docx', null],
            'PDF không có lớp văn bản' => ['cv.pdf', self::pdf('')],
            'PDF hỏng' => ['cv.pdf', "%PDF-1.4\nhong"],
        ];
    }

    #[DataProvider('unreadableFiles')]
    public function test_unreadable_file_is_submitted_without_calling_ai(string $name, ?string $body): void
    {
        $file = $body === null
            ? UploadedFile::fake()->create($name, 100, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document')
            : UploadedFile::fake()->createWithContent($name, $body);

        $application = $this->uploadAndApply($this->makeStudent(), $file);

        $this->assertStringStartsWith(Resume::UNREADABLE, Resume::sole()->content);
        $this->assertSame('pending', $application->status);
        $this->assertNull($application->ai_score);
        $this->assertStringContainsString('Không đọc được nội dung CV', $application->ai_review);
        Http::assertNothingSent();
    }

    public function test_cv_without_content_is_not_sent(): void
    {
        $student = $this->makeStudent();
        $resume = $this->makeResume($student, ['content' => null]);

        $application = app(ApplicationService::class)->apply($student, $this->makeJob($this->makeCompany()), $resume);

        $this->assertNull($application->fresh()->ai_score);
        Http::assertNothingSent();
    }

    public function test_unreadable_cv_does_not_use_the_daily_quota(): void
    {
        config(['recruitment.max_daily_ai_calls' => 1]);
        $student = $this->makeStudent();
        $company = $this->makeCompany();
        $apply = fn (array $resume) => app(ApplicationService::class)
            ->apply($student, $this->makeJob($company), $this->makeResume($student, $resume))->fresh();

        $this->assertNull($apply(['content' => Resume::UNREADABLE.' Lý do.'])->ai_score);
        $this->assertSame(5, (int) $apply([])->ai_score);
    }

    public function test_text_of_a_real_pdf_is_extracted_and_sent(): void
    {
        $application = $this->uploadAndApply($this->makeStudent(), UploadedFile::fake()->createWithContent('cv.pdf', self::pdf('Skills: PHP Laravel MySQL')));

        $this->assertSame('Skills: PHP Laravel MySQL', Resume::sole()->content);
        $this->assertSame(5, (int) $application->ai_score);
        Http::assertSent(fn ($request) => str_contains($request['messages'][1]['content'], 'Skills: PHP Laravel MySQL'));
    }
}
