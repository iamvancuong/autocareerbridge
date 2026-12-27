<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Collaboration extends Model
{
    /** Số ngày phải chờ trước khi gửi lại yêu cầu đã bị từ chối. */
    public const RESEND_COOLDOWN_DAYS = 30;

    protected $fillable = ['company_id', 'university_id', 'status', 'initiated_by'];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function university()
    {
        return $this->belongsTo(University::class);
    }

    /**
     * Bên đã gửi yêu cầu: 'company' hoặc 'university'.
     *
     * Bản ghi cũ có thể lưu thẳng tên vai trò phụ (hiring, academic_affairs) hoặc
     * để trống, nên phải quy về đúng một trong hai bên trước khi so sánh.
     */
    public function getInitiatorSideAttribute(): string
    {
        return in_array($this->initiated_by, ['university', 'academic_affairs'], true) ? 'university' : 'company';
    }

    public function resendAvailableAt(): Carbon
    {
        return $this->updated_at->copy()->addDays(self::RESEND_COOLDOWN_DAYS);
    }

    public function canBeResent(): bool
    {
        return $this->status === 'rejected' && now()->gte($this->resendAvailableAt());
    }
}
