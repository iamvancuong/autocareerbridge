<?php

namespace Tests\Unit;

use App\Services\CvRedactor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CvRedactorTest extends TestCase
{
    public static function keptTexts(): array
    {
        return [
            'khoảng thời gian' => ['Thực tập 01-2020 - 05-2021'],
            'ngày tháng' => ['Ngày 01/02/2020 đến 03/04/2021'],
            'điểm và năm' => ['GPA 3.45/4.0, tốt nghiệp 2026'],
            'phiên bản' => ['Laravel 12, PHP 8.2, MySQL 8.0'],
        ];
    }

    #[DataProvider('keptTexts')]
    public function test_ordinary_text_is_kept(string $text): void
    {
        $this->assertSame($text, (new CvRedactor)->redact($text, 'Trần Thị Hoa', 'SV001'));
    }

    public function test_single_word_name_is_not_masked(): void
    {
        $this->assertSame('An toàn thông tin', (new CvRedactor)->redact('An toàn thông tin', 'An'));
    }

    public function test_landline_and_unspaced_contacts_are_masked(): void
    {
        $this->assertSame(
            'ĐT [ĐÃ ẨN], [ĐÃ ẨN] - [ĐÃ ẨN]',
            (new CvRedactor)->redact('ĐT (024) 38 389 633, 0912345678 - a_b@humg.edu.vn')
        );
    }

    public function test_invalid_utf8_is_refused_instead_of_sent_unmasked(): void
    {
        $this->expectException(\RuntimeException::class);
        (new CvRedactor)->redact("abc \xC3\x28 a@b.vn");
    }
}
