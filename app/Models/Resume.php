<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Resume extends Model {
    /** Vùng lưu riêng tư: tệp CV không có URL công khai, chỉ mở qua ResumeFileController. */
    public const DISK = 'local';

    protected $fillable = ['student_id', 'file_path', 'original_name', 'content', 'is_default'];
    protected function casts(): array { return ['is_default' => 'boolean']; }
    public function student() { return $this->belongsTo(Student::class); }

    public function fileExists(): bool
    {
        return \Illuminate\Support\Facades\Storage::disk(self::DISK)->exists($this->file_path);
    }
}