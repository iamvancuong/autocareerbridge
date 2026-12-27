<?php

use App\Models\Resume;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Chạy một lần khi nâng cấp từ bản lưu CV ở disk public. Chạy lại nhiều lần vẫn an toàn.
Artisan::command('resumes:secure', function () {
    $public = Storage::disk('public');
    $private = Storage::disk(Resume::DISK);
    $moved = 0;

    foreach ($public->files('resumes') as $path) {
        // Chỉ xóa bản công khai khi chắc chắn bản riêng tư đã đủ nội dung.
        if (! $private->exists($path)) {
            $private->put($path, $public->get($path));
        }
        if ($private->size($path) !== $public->size($path)) {
            $this->error("Bỏ qua {$path}: bản sao không khớp kích thước.");

            continue;
        }
        $public->delete($path);
        $moved++;
    }

    $this->info("Đã chuyển {$moved} tệp CV sang vùng riêng tư.");
})->purpose('Chuyển CV từ vùng công khai sang vùng riêng tư');
