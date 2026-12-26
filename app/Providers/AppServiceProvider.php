<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Mặc định Laravel dựng thanh phân trang bằng lớp CSS của Tailwind, trong
        // khi toàn bộ giao diện dự án chạy Bootstrap 5. Không khai báo dòng này
        // thì các lớp như `w-5 h-5`, `relative inline-flex` không có CSS nào định
        // nghĩa, khiến thanh phân trang xổ dọc và icon SVG phóng to bất thường.
        Paginator::useBootstrapFive();

        // Cơ sở dữ liệu lưu giờ UTC. Mọi thời điểm hiện ra cho người dùng phải qua hàm
        // này để đổi sang giờ Việt Nam. Không dùng cho cột chỉ có ngày như expires_at.
        Carbon::macro('vnFormat', function (string $format): string {
            /** @var Carbon $this */
            return $this->copy()->setTimezone(config('recruitment.timezone'))->format($format);
        });
    }
}
