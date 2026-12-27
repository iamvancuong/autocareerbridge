<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Application extends Model
{
    protected $fillable = ['job_id', 'student_id', 'resume_id', 'consented_at', 'status', 'ai_score', 'ai_review', 'hr_feedback', 'withdrawn_at'];

    /**
     * Lấy cả tin đã gỡ (soft delete): hồ sơ đã nộp vẫn phải xem và quyết định được,
     * nếu không hồ sơ chờ sẽ kẹt và chiếm mãi một lượt nộp của sinh viên.
     */
    public function job()
    {
        return $this->belongsTo(Job::class)->withTrashed();
    }

    protected function casts(): array
    {
        return ['consented_at' => 'datetime', 'withdrawn_at' => 'datetime'];
    }

    public function resume()
    {
        return $this->belongsTo(Resume::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    /** Nhãn tiếng Việt và màu của từng trạng thái; mọi màn hình dùng chung một nguồn. */
    public const STATUS_LABELS = [
        'pending' => 'Chờ duyệt',
        'reviewed' => 'Đã xem',
        'accepted' => 'Chấp nhận',
        'rejected' => 'Từ chối',
    ];

    public const STATUS_BADGES = [
        'pending' => 'bg-warning text-dark',
        'reviewed' => 'bg-info text-dark',
        'accepted' => 'bg-success',
        'rejected' => 'bg-danger',
    ];

    /** Hồ sơ còn hiệu lực (chưa bị sinh viên rút). */
    public function scopeActive($query)
    {
        return $query->whereNull($this->qualifyColumn('withdrawn_at'));
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->withdrawn_at ? 'Đã rút' : (self::STATUS_LABELS[$this->status] ?? $this->status);
    }

    public function getStatusBadgeAttribute(): string
    {
        return $this->withdrawn_at ? 'bg-secondary' : (self::STATUS_BADGES[$this->status] ?? 'bg-secondary');
    }

    /** Nhật ký quyết định, mới nhất xếp trước. */
    public function decisions()
    {
        return $this->hasMany(ApplicationDecision::class)->latest()->latest('id');
    }
}
