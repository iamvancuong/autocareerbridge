<?php

namespace Tests\Feature;

use App\Models\Major;
use App\Models\Student;
use App\Models\University;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsRecruitmentData;
use Tests\TestCase;

/** Nhà trường chọn ngành đào tạo và tra cứu sinh viên của mình (FR-05). */
class UniversityStudentLookupTest extends TestCase
{
    use BuildsRecruitmentData, RefreshDatabase;

    private function otherMajor(): Major
    {
        return Major::firstOrCreate(['name' => 'Kỹ thuật mỏ', 'field_id' => $this->major()->field_id]);
    }

    private function enrol(University $university, string $name, string $code, ?Major $major = null): Student
    {
        $student = $this->makeStudent(['name' => $name, 'email' => strtolower($code).'@example.com']);
        $student->update([
            'university_id' => $university->id,
            'major_id' => ($major ?? $this->major())->id,
            'student_code' => $code,
        ]);

        return $student;
    }

    /** @return list<string> mã sinh viên trong kết quả, đã sắp xếp */
    private function search(array $query = []): array
    {
        return $this->get(route('university.students.index', $query))
            ->assertOk()
            ->viewData('students')
            ->pluck('student_code')->sort()->values()->all();
    }

    public function test_university_updates_only_its_own_majors(): void
    {
        $university = $this->makeUniversity();
        $other = $this->makeUniversity('Trường B');
        $university->majors()->attach($this->major());
        $other->majors()->attach($this->major());

        $this->actingAs($university->user)
            ->post(route('university.majors.store'), ['majors' => [$this->otherMajor()->id]])
            ->assertSessionHas('success');

        $this->assertSame(['Kỹ thuật mỏ'], $university->majors()->pluck('name')->all());
        $this->assertSame(['Kỹ thuật phần mềm'], $other->majors()->pluck('name')->all());
    }

    public function test_invalid_major_keeps_the_current_selection(): void
    {
        $university = $this->makeUniversity();
        $university->majors()->attach($this->major());
        $removed = $this->otherMajor();
        $removed->delete();
        $this->actingAs($university->user);

        foreach ([[$removed->id], [$this->major()->id, $removed->id], ['abc'], 'abc'] as $input) {
            $this->from(route('university.majors.index'))
                ->post(route('university.majors.store'), ['majors' => $input])
                ->assertRedirect(route('university.majors.index'))
                ->assertSessionHasErrors();
        }

        $this->assertSame(['Kỹ thuật phần mềm'], $university->majors()->pluck('name')->all());
    }

    public function test_selection_is_restored_when_a_major_disappears_while_saving(): void
    {
        $university = $this->makeUniversity();
        $university->majors()->attach($this->major());
        $vanishing = $this->otherMajor();
        $done = false;
        // Xóa ngành ngay sau câu truy vấn kiểm tra tồn tại, trước khi lưu.
        DB::listen(function ($query) use ($vanishing, &$done) {
            if (! $done && str_contains($query->sql, 'count(') && str_contains($query->sql, '"majors"')) {
                $done = true;
                DB::table('majors')->where('id', $vanishing->id)->delete();
            }
        });

        $this->actingAs($university->user)
            ->post(route('university.majors.store'), ['majors' => [$vanishing->id]])
            ->assertServerError();

        $this->assertTrue($done, 'Bài thử phải xóa được ngành giữa chừng.');
        $this->assertSame(['Kỹ thuật phần mềm'], $university->majors()->pluck('name')->all());
    }

    public function test_university_can_clear_all_its_majors(): void
    {
        $university = $this->makeUniversity();
        $university->majors()->attach($this->major());

        $this->actingAs($university->user)
            ->post(route('university.majors.store'))
            ->assertSessionHas('success');

        $this->assertSame(0, $university->majors()->count());
    }

    public function test_academic_officer_works_on_behalf_of_its_university(): void
    {
        $university = $this->makeUniversity();
        $this->enrol($university, 'Nguyễn An', 'A001');
        $this->enrol($this->makeUniversity('Trường B'), 'Trần Bình', 'B001');

        $this->actingAs($this->makeAcademicAffair($university))
            ->post(route('university.majors.store'), ['majors' => [$this->major()->id]])
            ->assertSessionHas('success');

        $this->assertSame(['Kỹ thuật phần mềm'], $university->majors()->pluck('name')->all());
        $this->assertSame(['A001'], $this->search());
    }

    public function test_students_are_found_by_code_name_email_and_major(): void
    {
        $university = $this->makeUniversity();
        $this->enrol($university, 'Nguyen An', 'A001');
        $this->enrol($university, 'Tran Binh', 'A002', $this->otherMajor());
        $this->enrol($university, 'Nguyen Chi', 'A003', $this->otherMajor());
        $this->actingAs($university->user);

        $this->assertSame(['A001', 'A002', 'A003'], $this->search());
        $this->assertSame(['A002'], $this->search(['search' => 'A002']));
        $this->assertSame(['A001', 'A003'], $this->search(['search' => 'Nguyen']));
        $this->assertSame(['A003'], $this->search(['search' => 'a003@example.com']));
        $this->assertSame(['A002', 'A003'], $this->search(['major_id' => $this->otherMajor()->id]));
        $this->assertSame(['A003'], $this->search(['search' => 'Nguyen', 'major_id' => $this->otherMajor()->id]));
        $this->assertSame([], $this->search(['search' => 'khong-co']));
    }

    public function test_students_of_another_university_are_never_returned(): void
    {
        $university = $this->makeUniversity();
        $other = $this->makeUniversity('Trường B');
        $this->enrol($university, 'Nguyen An', 'A001');
        $this->enrol($other, 'Nguyen Binh', 'B001');
        $this->enrol($other, 'Nguyen Chi', 'B002', $this->otherMajor());
        $this->actingAs($university->user);

        $this->assertSame(['A001'], $this->search());
        $this->assertSame(['A001'], $this->search(['search' => 'Nguyen']));
        $this->assertSame([], $this->search(['search' => 'B001']));
        $this->assertSame([], $this->search(['search' => 'b001@example.com']));
        $this->assertSame([], $this->search(['major_id' => $this->otherMajor()->id]));
        $this->assertSame(['A001'], $this->search(['university_id' => $other->id]));

        // Số đếm theo ngành cũng không được cộng sinh viên trường khác.
        $page = $this->get(route('university.students.index'));
        $this->assertSame(1, $page->viewData('totalStudents'));
        $this->assertSame([$this->major()->id => 1], $page->viewData('countsByMajor')->map(fn ($n) => (int) $n)->all());
    }

    public function test_other_roles_cannot_open_the_student_list_or_change_majors(): void
    {
        $this->get(route('university.students.index'))->assertRedirect(route('login'));

        foreach ([$this->makeStudent()->user, $this->makeCompany()->user] as $user) {
            $this->actingAs($user)->get(route('university.students.index'))->assertForbidden();
            $this->post(route('university.majors.store'), ['majors' => []])->assertForbidden();
        }
    }
}
