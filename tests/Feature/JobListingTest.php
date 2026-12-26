<?php

namespace Tests\Feature;

use App\Models\Major;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsRecruitmentData;
use Tests\TestCase;

/** N2 — Danh sách việc làm phân trang, giữ bộ lọc và đưa tin đúng ngành lên đầu. */
class JobListingTest extends TestCase
{
    use BuildsRecruitmentData, RefreshDatabase;

    public function test_list_is_paginated_without_missing_or_repeating_jobs(): void
    {
        $company = $this->makeCompany();
        for ($i = 0; $i < 15; $i++) {
            $this->makeJob($company, ['title' => "Tin {$i}"]);
        }

        $first = $this->get(route('jobs.index'))->viewData('jobs');
        $second = $this->get(route('jobs.index', ['page' => 2]))->viewData('jobs');

        $this->assertSame([12, 3, 15], [$first->count(), $second->count(), $first->total()]);
        $this->assertCount(15, $first->pluck('id')->merge($second->pluck('id'))->unique());
    }

    public function test_filters_survive_paging(): void
    {
        $company = $this->makeCompany();
        for ($i = 0; $i < 13; $i++) {
            $this->makeJob($company, ['title' => "Kỹ sư {$i}"]);
        }
        $this->makeJob($company, ['title' => 'Kế toán']);

        $jobs = $this->get(route('jobs.index', ['search' => 'Kỹ sư', 'major_id' => $this->major()->id]))->viewData('jobs');

        $this->assertSame(13, $jobs->total());
        $this->assertStringContainsString('search=', $jobs->nextPageUrl());
        $this->assertStringContainsString('major_id=', $jobs->nextPageUrl());
    }

    public function test_matching_major_comes_first_across_pages(): void
    {
        $student = $this->makeStudent();
        $company = $this->makeCompany();
        $match = $this->makeJob($company, ['title' => 'Đúng ngành', 'created_at' => now()->subYear()]);
        $other = Major::create(['name' => 'Kế toán', 'field_id' => $this->major()->field_id]);
        for ($i = 0; $i < 13; $i++) {
            $this->makeJob($company, ['major_id' => $other->id]);
        }

        $jobs = $this->actingAs($student->user)->get(route('jobs.index'))->viewData('jobs');

        $this->assertSame($match->id, $jobs->first()->id);
    }
}
