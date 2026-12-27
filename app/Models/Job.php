<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Job extends Model
{
    use SoftDeletes;

    protected $fillable = ['company_id', 'major_id', 'title', 'description', 'requirements', 'is_approved', 'expires_at'];

    protected function casts(): array
    {
        return ['is_approved' => 'boolean', 'expires_at' => 'date'];
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function major()
    {
        return $this->belongsTo(Major::class);
    }

    public function applications()
    {
        return $this->hasMany(Application::class);
    }

    /** Ngày hôm nay theo giờ Việt Nam, dạng Y-m-d. */
    public static function today(): string
    {
        return now(config('recruitment.timezone'))->toDateString();
    }

    /** Tin đang nhận hồ sơ: đã duyệt và chưa quá hạn nộp. */
    public function scopeOpen($query)
    {
        return $query->where('is_approved', true)->where(
            fn ($q) => $q->whereNull('expires_at')->orWhereDate('expires_at', '>=', static::today())
        );
    }

    /** Hết ngày hạn nộp mới tính là quá hạn. Xét lúc đọc nên không cần tác vụ định kỳ. */
    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->toDateString() < static::today();
    }

    /**
     * Tin đã duyệt thì ai cũng xem được. Tin chờ duyệt (kể cả tin vừa bị sửa lại)
     * chỉ dành cho quản trị viên, doanh nghiệp sở hữu và sinh viên đã nộp hồ sơ.
     */
    public function isViewableBy(?User $user): bool
    {
        if ($this->is_approved) {
            return true;
        }
        if (! $user) {
            return false;
        }
        if ($user->role === 'admin') {
            return true;
        }
        if ($user->hasCompanyRole()) {
            return $user->active_company?->id === $this->company_id;
        }

        return $user->role === 'student' && $user->student
            && $this->applications()->where('student_id', $user->student->id)->exists();
    }

    /**
     * Mô tả công việc ở dạng văn bản thuần, dùng cho thẻ tóm tắt và prompt gửi AI.
     *
     * Mô tả được soạn bằng CKEditor nên là HTML. Nếu chỉ gọi strip_tags() thì các
     * mục danh sách sẽ dính liền nhau ("...kiểm thửThực hiện..."), vì vậy phải
     * chèn khoảng trắng tại vị trí các thẻ đóng khối trước khi gỡ thẻ.
     */
    public function getPlainDescriptionAttribute(): string
    {
        return static::toPlainText($this->description);
    }

    public function getPlainRequirementsAttribute(): string
    {
        return static::toPlainText($this->requirements);
    }

    public static function toPlainText(?string $html): string
    {
        $spaced = preg_replace('#</(li|p|h[1-6]|ul|ol|blockquote|div)>#i', ' ', (string) $html);

        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($spaced))));
    }
}
