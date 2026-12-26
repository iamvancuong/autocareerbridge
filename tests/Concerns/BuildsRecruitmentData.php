<?php

namespace Tests\Concerns;

use App\Models\AcademicAffair;
use App\Models\Application;
use App\Models\Company;
use App\Models\Field;
use App\Models\Hiring;
use App\Models\Job;
use App\Models\Major;
use App\Models\Resume;
use App\Models\Student;
use App\Models\University;
use App\Models\User;

/** Dựng dữ liệu tối thiểu cho các test nghiệp vụ tuyển dụng. */
trait BuildsRecruitmentData
{
    private ?Major $sharedMajor = null;

    protected function makeUser(string $role, array $attributes = []): User
    {
        return User::factory()->create(['role' => $role, 'is_active' => true] + $attributes);
    }

    protected function major(): Major
    {
        return $this->sharedMajor ??= Major::create([
            'name' => 'Kỹ thuật phần mềm',
            'field_id' => Field::create(['name' => 'Công nghệ thông tin'])->id,
        ]);
    }

    protected function makeCompany(string $name = 'Công ty A'): Company
    {
        return Company::create([
            'user_id' => $this->makeUser('company')->id,
            'company_name' => $name,
            'address' => 'Hà Nội',
            'description' => 'Mô tả gốc',
        ]);
    }

    protected function makeHiring(Company $company): User
    {
        $user = $this->makeUser('hiring');
        Hiring::create(['user_id' => $user->id, 'company_id' => $company->id, 'position' => 'HR']);

        return $user;
    }

    protected function makeUniversity(string $name = 'Trường A'): University
    {
        return University::create([
            'user_id' => $this->makeUser('university')->id,
            'university_name' => $name,
            'address' => 'Hà Nội',
            'description' => 'Mô tả gốc',
        ]);
    }

    protected function makeAcademicAffair(University $university): User
    {
        $user = $this->makeUser('academic_affairs');
        AcademicAffair::create(['user_id' => $user->id, 'university_id' => $university->id, 'department' => 'Đào tạo']);

        return $user;
    }

    protected function makeStudent(array $userAttributes = []): Student
    {
        return Student::create([
            'user_id' => $this->makeUser('student', $userAttributes)->id,
            'university_id' => $this->makeUniversity()->id,
            'major_id' => $this->major()->id,
            'student_code' => 'SV' . fake()->unique()->numberBetween(1000, 9999),
        ]);
    }

    protected function makeResume(Student $student, array $attributes = []): Resume
    {
        return Resume::create($attributes + [
            'student_id' => $student->id,
            'file_path' => 'resumes/' . fake()->unique()->uuid() . '.pdf',
            'original_name' => 'cv.pdf',
            'content' => 'Kỹ năng: PHP, Laravel, MySQL.',
            'is_default' => true,
        ]);
    }

    protected function makeJob(Company $company, array $attributes = []): Job
    {
        return Job::create($attributes + [
            'company_id' => $company->id,
            'major_id' => $this->major()->id,
            'title' => 'Lập trình viên PHP',
            'description' => 'Mô tả công việc.',
            'requirements' => 'PHP, Laravel.',
            'is_approved' => true,
        ]);
    }

    protected function makeApplication(Job $job, Student $student, array $attributes = []): Application
    {
        return Application::create($attributes + [
            'job_id' => $job->id,
            'student_id' => $student->id,
            'status' => 'pending',
        ]);
    }
}
