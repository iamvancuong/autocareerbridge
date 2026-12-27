<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Resume extends Model
{
    /** Vùng lưu riêng tư: tệp CV không có URL công khai, chỉ mở qua ResumeFileController. */
    public const DISK = 'local';

    /** Đứng đầu cột content khi không đọc được tệp; phần sau là lý do, không phải nội dung CV. */
    public const UNREADABLE = '[Chưa trích xuất được nội dung]';

    protected $fillable = ['student_id', 'file_path', 'original_name', 'content', 'is_default'];

    protected function casts(): array
    {
        return ['is_default' => 'boolean'];
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    /** Có văn bản thật của CV để chấm điểm hay không. */
    public function hasReadableContent(): bool
    {
        $content = trim((string) $this->content);

        return $content !== '' && ! str_starts_with($content, self::UNREADABLE);
    }

    public function fileExists(): bool
    {
        return Storage::disk(self::DISK)->exists($this->file_path);
    }
}
