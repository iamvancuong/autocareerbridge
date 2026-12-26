<?php

namespace Tests\Feature;

use App\Models\Field;
use App\Models\Major;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsRecruitmentData;
use Tests\TestCase;

/**
 * Khóa ngoại tới danh mục được khai báo xóa lan truyền: nếu cho xóa ngành đang dùng thì
 * sinh viên, tin tuyển dụng và hồ sơ ứng tuyển sẽ mất vĩnh viễn.
 */
class CatalogDeletionTest extends TestCase
{
    use BuildsRecruitmentData, RefreshDatabase;

    private function deleteMajor(Major $major)
    {
        return $this->actingAs($this->makeUser('admin'))->delete(route('admin.catalog.majors.destroy', $major));
    }

    public function test_field_with_majors_cannot_be_deleted(): void
    {
        $application = $this->makeApplication($this->makeJob($this->makeCompany()), $this->makeStudent());

        $this->actingAs($this->makeUser('admin'))
            ->delete(route('admin.catalog.fields.destroy', $this->major()->field_id))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertModelExists($this->major()->field);
        $this->assertModelExists($this->major());
        $this->assertModelExists($application);
    }

    public function test_major_with_students_cannot_be_deleted(): void
    {
        $student = $this->makeStudent();

        $this->deleteMajor($this->major())->assertRedirect()->assertSessionHas('error');

        $this->assertModelExists($this->major());
        $this->assertModelExists($student);
    }

    public function test_major_with_a_job_cannot_be_deleted(): void
    {
        $job = $this->makeJob($this->makeCompany());

        $this->deleteMajor($this->major())->assertSessionHas('error');

        $this->assertModelExists($this->major());
        $this->assertModelExists($job);
    }

    public function test_major_used_only_by_a_removed_job_cannot_be_deleted(): void
    {
        $job = $this->makeJob($this->makeCompany());
        $job->delete();

        $this->deleteMajor($this->major())->assertSessionHas('error');

        $this->assertModelExists($this->major());
        $this->assertSoftDeleted($job);
    }

    public function test_major_taught_by_a_university_cannot_be_deleted(): void
    {
        $this->makeUniversity()->majors()->attach($this->major());

        $this->deleteMajor($this->major())->assertSessionHas('error');

        $this->assertModelExists($this->major());
        $this->assertDatabaseCount('major_university', 1);
    }

    public function test_unused_major_then_its_field_can_be_deleted(): void
    {
        $major = $this->major();
        $field = Field::findOrFail($major->field_id);

        $this->deleteMajor($major)->assertSessionHas('success');
        $this->delete(route('admin.catalog.fields.destroy', $field))->assertSessionHas('success');

        $this->assertModelMissing($major);
        $this->assertModelMissing($field);
    }
}
