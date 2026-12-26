<?php

namespace App\Services;

use Illuminate\Support\Str;

/**
 * Che thông tin định danh trước khi gửi CV sang dịch vụ AI bên ngoài.
 *
 * Giới hạn: chỉ nhận diện email, số điện thoại Việt Nam, mã sinh viên và họ tên đã
 * đăng ký trong hệ thống. Địa chỉ nhà, ngày sinh, tên viết tắt hay liên kết mạng xã
 * hội có thể vẫn còn, nên không được coi đây là ẩn danh hoàn toàn.
 */
class CvRedactor
{
    public const MASK = '[ĐÃ ẨN]';

    public function redact(string $text, ?string $fullName = null, ?string $studentCode = null): string
    {
        $patterns = [
            '/[\p{L}\p{N}._%+\-]+@[\p{L}\p{N}.\-]+\.\p{L}{2,}/u',
            // Giữa các chữ số cho phép tối đa 2 ký tự ngăn cách, để không nuốt nhầm
            // khoảng thời gian dạng "01-2020 - 05-2021".
            '/(?<!\d)\(?(?:\+?84|0)(?:[\s.\-()]{0,2}\d){8,10}(?!\d)/u',
        ];

        // Tên chỉ có một từ (ví dụ "An") trùng quá nhiều từ thường nên không che.
        $words = preg_split('/\s+/u', trim((string) $fullName), -1, PREG_SPLIT_NO_EMPTY);
        if (count($words) >= 2) {
            foreach ([$words, array_map(fn ($w) => Str::ascii($w), $words)] as $variant) {
                $name = implode('\s+', array_map(fn ($w) => preg_quote($w, '/'), $variant));
                $patterns[] = '/(?<![\p{L}\p{N}])' . $name . '(?![\p{L}\p{N}])/iu';
            }
        }

        if (mb_strlen(trim((string) $studentCode)) >= 4) {
            $patterns[] = '/(?<![\p{L}\p{N}])' . preg_quote(trim($studentCode), '/') . '(?![\p{L}\p{N}])/iu';
        }

        $redacted = preg_replace($patterns, self::MASK, $text);

        // preg_replace trả về null khi văn bản không phải UTF-8 hợp lệ. Thà không gửi
        // còn hơn gửi bản chưa che.
        if ($redacted === null) {
            throw new \RuntimeException('Không che được thông tin định danh trong CV.');
        }

        return $redacted;
    }
}
