<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsRecruitmentData;
use Tests\TestCase;

/** Người dùng xem và đánh dấu đã đọc thông báo của chính mình (FR-15). */
class NotificationPageTest extends TestCase
{
    use BuildsRecruitmentData, RefreshDatabase;

    private function notify(User $user, string $title): Notification
    {
        return Notification::create([
            'user_id' => $user->id,
            'title' => $title,
            'message' => 'Nội dung',
            'type' => 'info',
            'url' => route('jobs.index'),
        ]);
    }

    public function test_page_lists_only_own_notifications_and_marks_them_read(): void
    {
        $me = $this->makeUser('student');
        $mine = $this->notify($me, 'Thông báo của tôi');
        $theirs = $this->notify($this->makeUser('student'), 'Thông báo người khác');

        $this->actingAs($me)->get(route('notifications.index'))
            ->assertOk()->assertSee('Thông báo của tôi')->assertDontSee('Thông báo người khác');

        $this->assertTrue((bool) $mine->fresh()->is_read);
        $this->assertFalse((bool) $theirs->fresh()->is_read);
    }

    public function test_opening_a_notification_marks_only_that_one_read(): void
    {
        $me = $this->makeUser('student');
        $first = $this->notify($me, 'Thứ nhất');
        $second = $this->notify($me, 'Thứ hai');

        $this->actingAs($me)->get(route('notifications.read', $first))->assertRedirect(route('jobs.index'));

        $this->assertTrue((bool) $first->fresh()->is_read);
        $this->assertFalse((bool) $second->fresh()->is_read);
    }

    public function test_someone_elses_notification_cannot_be_opened(): void
    {
        $theirs = $this->notify($this->makeUser('company'), 'Riêng tư');

        $this->actingAs($this->makeUser('student'))
            ->get(route('notifications.read', $theirs))->assertForbidden();

        $this->assertFalse((bool) $theirs->fresh()->is_read);
    }
}
