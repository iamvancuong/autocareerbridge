<?php

namespace Tests\Feature;

use App\Models\Collaboration;
use App\Models\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsRecruitmentData;
use Tests\TestCase;

/** M2 — Chỉ bên nhận được quyết định yêu cầu hợp tác, tính theo tổ chức chứ không theo vai trò. */
class CollaborationWorkflowTest extends TestCase
{
    use BuildsRecruitmentData, RefreshDatabase;

    public function test_sending_side_cannot_decide_its_own_request(): void
    {
        $company = $this->makeCompany();
        $university = $this->makeUniversity();
        $hiring = $this->makeHiring($company);

        $this->actingAs($hiring)->post(route('collaborations.store'), ['university_id' => $university->id]);
        $collab = Collaboration::firstOrFail();
        $this->assertSame('company', $collab->initiated_by);

        foreach ([$hiring, $company->user] as $user) {
            foreach (['approved', 'rejected'] as $status) {
                $this->actingAs($user)->put(route('collaborations.update', $collab), compact('status'))->assertForbidden();
            }
            $this->actingAs($user)->get(route('collaborations.index'))->assertOk()->assertDontSee('Phê duyệt');
        }
        $this->assertSame('pending', $collab->fresh()->status);
    }

    public function test_academic_affairs_can_decide_and_the_company_is_notified(): void
    {
        $company = $this->makeCompany('Công ty Gửi');
        $university = $this->makeUniversity();
        $staff = $this->makeAcademicAffair($university);
        $this->actingAs($this->makeHiring($company))->post(route('collaborations.store'), ['university_id' => $university->id]);
        $collab = Collaboration::firstOrFail();

        $this->actingAs($staff)->get(route('collaborations.index'))->assertSee('Công ty Gửi')->assertSee('Phê duyệt');
        $this->actingAs($staff)->put(route('collaborations.update', $collab), ['status' => 'approved'])->assertSessionHas('success');

        $this->assertSame('approved', $collab->fresh()->status);
        $this->assertSame($company->user_id, Notification::where('title', 'Yêu cầu hợp tác đã được duyệt')->sole()->user_id);
    }

    public function test_company_decides_a_request_sent_by_academic_affairs(): void
    {
        $company = $this->makeCompany();
        $university = $this->makeUniversity();
        $staff = $this->makeAcademicAffair($university);
        $this->actingAs($staff)->get(route('companies.index'))->assertSee('Gửi Yêu cầu Hợp tác');
        $this->actingAs($staff)->post(route('collaborations.store'), ['company_id' => $company->id]);
        $collab = Collaboration::firstOrFail();

        $this->actingAs($university->user)->put(route('collaborations.update', $collab), ['status' => 'approved'])->assertForbidden();
        $this->actingAs($this->makeHiring($company))->put(route('collaborations.update', $collab), ['status' => 'rejected']);

        $this->assertSame('rejected', $collab->fresh()->status);
        $this->assertSame($university->user_id, Notification::where('title', 'Yêu cầu hợp tác bị từ chối')->sole()->user_id);
    }

    public function test_unrelated_company_is_forbidden_and_second_decision_shows_an_error(): void
    {
        $university = $this->makeUniversity();
        $collab = Collaboration::create([
            'company_id' => $this->makeCompany()->id, 'university_id' => $university->id,
            'status' => 'pending', 'initiated_by' => 'university',
        ]);

        $this->actingAs($this->makeCompany('Khác')->user)
            ->put(route('collaborations.update', $collab), ['status' => 'approved'])->assertForbidden();

        $owner = $collab->company->user;
        $this->actingAs($owner)->put(route('collaborations.update', $collab), ['status' => 'approved'])->assertSessionHas('success');
        $this->actingAs($owner)->put(route('collaborations.update', $collab), ['status' => 'rejected'])
            ->assertRedirect()->assertSessionHas('error');
        $this->assertSame('approved', $collab->fresh()->status);
    }

    public function test_rejected_request_can_be_resent_only_after_the_cooldown(): void
    {
        $company = $this->makeCompany();
        $university = $this->makeUniversity();
        $collab = Collaboration::create([
            'company_id' => $company->id, 'university_id' => $university->id,
            'status' => 'rejected', 'initiated_by' => 'university',
        ]);

        $this->actingAs($company->user)->get(route('universities.index'))->assertSee('Có thể gửi lại từ');
        $this->post(route('collaborations.store'), ['university_id' => $university->id])->assertSessionHas('error');
        $this->assertSame('rejected', $collab->fresh()->status);

        $this->travel(31)->days();
        $this->get(route('universities.index'))->assertSee('Gửi lại Yêu cầu');
        $this->post(route('collaborations.store'), ['university_id' => $university->id])->assertSessionHas('success');
        $this->assertSame(['pending', 'company'], [$collab->fresh()->status, $collab->fresh()->initiated_by]);
    }
}
