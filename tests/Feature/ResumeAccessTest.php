<?php

namespace Tests\Feature;

use App\Models\Resume;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsRecruitmentData;
use Tests\TestCase;

/** M4 — CV lưu riêng tư, chỉ mở qua kiểm tra quyền, và HR luôn thấy đúng CV đã nộp. */
class ResumeAccessTest extends TestCase
{
    use BuildsRecruitmentData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        config(['services.openai.key' => null]);
    }

    private function storedResume($student, string $body = 'NOI-DUNG-CV', array $attributes = []): Resume
    {
        $resume = $this->makeResume($student, $attributes);
        Storage::disk('local')->put($resume->file_path, $body);

        return $resume;
    }

    public function test_uploaded_cv_is_stored_privately(): void
    {
        $student = $this->makeStudent();

        $this->actingAs($student->user)->post(route('student.resumes.store'), [
            'cv_file' => UploadedFile::fake()->create('cv.docx', 100, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
            'is_default' => '1',
        ])->assertSessionHas('success');

        $resume = Resume::sole();
        Storage::disk('local')->assertExists($resume->file_path);
        Storage::disk('public')->assertMissing($resume->file_path);
        $this->assertTrue($resume->is_default);
        $this->get(route('student.resumes.index'))->assertSee(route('resumes.file', $resume));
    }

    public function test_upload_rejects_wrong_type_and_oversized_files(): void
    {
        $this->actingAs($this->makeStudent()->user);

        $this->post(route('student.resumes.store'), ['cv_file' => UploadedFile::fake()->create('x.exe', 10)])->assertSessionHasErrors('cv_file');
        $this->post(route('student.resumes.store'), ['cv_file' => UploadedFile::fake()->create('x.pdf', 5121, 'application/pdf')])->assertSessionHasErrors('cv_file');
        $this->assertSame(0, Resume::count());
    }

    public function test_only_owner_and_receiving_company_can_open_a_cv(): void
    {
        $company = $this->makeCompany();
        $student = $this->makeStudent();
        $sent = $this->storedResume($student);
        $unsent = $this->storedResume($student, 'KHAC', ['is_default' => false]);
        $this->makeApplication($this->makeJob($company), $student, ['resume_id' => $sent->id]);

        $this->get(route('resumes.file', $sent))->assertRedirect(route('login'));

        foreach ([$student->user, $company->user, $this->makeHiring($company)] as $user) {
            $response = $this->actingAs($user)->get(route('resumes.file', $sent))->assertOk();
            $this->assertSame('NOI-DUNG-CV', $response->streamedContent());
        }

        $denied = [$this->makeStudent()->user, $this->makeCompany('Khác')->user, $this->makeUniversity()->user, $this->makeUser('admin')];
        foreach ($denied as $user) {
            $this->actingAs($user)->get(route('resumes.file', $sent))->assertForbidden();
        }

        // Công ty chỉ mở được CV đã nhận, không mở được CV khác của cùng sinh viên.
        $this->actingAs($company->user)->get(route('resumes.file', $unsent))->assertForbidden();
    }

    public function test_company_sees_the_submitted_cv_even_after_the_default_changes(): void
    {
        $company = $this->makeCompany();
        $student = $this->makeStudent();
        $original = $this->storedResume($student, attributes: ['original_name' => 'cv-goc.pdf']);
        $this->actingAs($student->user)->post(route('jobs.apply', $this->makeJob($company)), ['consent' => '1'])->assertSessionHas('success');

        $new = $this->storedResume($student, attributes: ['original_name' => 'cv-moi.pdf', 'is_default' => false]);
        $this->put(route('student.resumes.setDefault', $new));

        $application = $student->applications()->sole();
        $this->assertSame($original->id, $application->resume_id);
        $this->actingAs($company->user)->get(route('company.applications.show', $application))
            ->assertSee('cv-goc.pdf')->assertDontSee('cv-moi.pdf')->assertSee(route('resumes.file', $original));
    }

    public function test_deleting_a_cv_removes_the_file_but_keeps_the_application(): void
    {
        $company = $this->makeCompany();
        $student = $this->makeStudent();
        $resume = $this->storedResume($student);
        $application = $this->makeApplication($this->makeJob($company), $student, ['resume_id' => $resume->id]);

        $this->actingAs($this->makeStudent()->user)->delete(route('student.resumes.destroy', $resume))->assertForbidden();
        $this->actingAs($student->user)->delete(route('student.resumes.destroy', $resume))->assertSessionHas('success');

        Storage::disk('local')->assertMissing($resume->file_path);
        $this->assertNull($application->fresh()->resume_id);
        $this->actingAs($company->user)->get(route('company.applications.show', $application))->assertSee('Ứng viên đã xóa CV này');
    }

    public function test_secure_command_moves_public_files_and_is_repeatable(): void
    {
        Storage::disk('public')->put('resumes/cu.pdf', 'DU-LIEU');

        $this->artisan('resumes:secure')->assertSuccessful();
        $this->artisan('resumes:secure')->assertSuccessful();

        Storage::disk('public')->assertMissing('resumes/cu.pdf');
        $this->assertSame('DU-LIEU', Storage::disk('local')->get('resumes/cu.pdf'));
    }
}
