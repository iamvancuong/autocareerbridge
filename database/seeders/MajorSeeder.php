<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Field;
use App\Models\Major;

/**
 * Danh mục Khoa (Field) và Ngành (Major) THẬT của Trường Đại học Mỏ - Địa chất (HUMG),
 * theo thông tin tuyển sinh đại học chính quy năm 2025 (10 khoa đào tạo, 47 ngành).
 *
 * Nguồn: tuyensinh.humg.edu.vn và đề án tuyển sinh 2025. Mã ngành và tổ hợp xét tuyển
 * được lưu trong tài liệu docs/HUMG_catalog_nganh_2025.xlsx (không nhồi vào CSDL vì
 * bảng majors chỉ gồm name + field_id). Một số ngành có khoa quản lý mang tính tương đối,
 * xem cột "Cần xác nhận" trong file catalog.
 */
class MajorSeeder extends Seeder
{
    public function run()
    {
        $fields = [
            'Khoa Dầu khí và Năng lượng' => [
                'Kỹ thuật dầu khí',
                'Kỹ thuật khí thiên nhiên',
                'Công nghệ số trong thăm dò và khai thác tài nguyên thiên nhiên',
                'Kỹ thuật địa vật lý',
            ],
            'Khoa Mỏ' => [
                'Kỹ thuật mỏ',
                'Kỹ thuật tuyển khoáng',
                'An toàn - Vệ sinh lao động',
            ],
            'Khoa Khoa học và Kỹ thuật Địa chất' => [
                'Kỹ thuật địa chất',
                'Địa chất học',
                'Quản lý tài nguyên khoáng sản',
                'Đá quý - Đá mỹ nghệ',
                'Du lịch địa chất',
                'Quản lý và phân tích dữ liệu khoa học trái đất',
            ],
            'Khoa Trắc địa - Bản đồ và Quản lý đất đai' => [
                'Kỹ thuật trắc địa - bản đồ',
                'Quản lý đất đai',
                'Địa tin học',
                'Quản lý phát triển đô thị và bất động sản',
            ],
            'Khoa Công nghệ thông tin' => [
                'Công nghệ thông tin',
                'Khoa học dữ liệu',
            ],
            'Khoa Cơ điện' => [
                'Kỹ thuật cơ khí',
                'Kỹ thuật cơ điện tử',
                'Kỹ thuật cơ khí động lực',
                'Kỹ thuật ô tô',
                'Kỹ thuật điện',
                'Kỹ thuật điều khiển và tự động hoá',
                'Kỹ thuật Robot và Trí tuệ nhân tạo',
                'Công nghệ kỹ thuật điện, điện tử',
                'Kỹ thuật không gian',
            ],
            'Khoa Xây dựng' => [
                'Kỹ thuật xây dựng',
                'Xây dựng công trình ngầm thành phố và hệ thống tàu điện ngầm',
                'Kỹ thuật xây dựng công trình giao thông',
                'Địa kỹ thuật xây dựng',
                'Kỹ thuật tài nguyên nước',
                'Quản lý xây dựng',
                'Quản lý đô thị và công trình',
            ],
            'Khoa Kinh tế - Quản trị kinh doanh' => [
                'Quản trị kinh doanh',
                'Kế toán',
                'Tài chính - Ngân hàng',
                'Quản lý công nghiệp',
            ],
            'Khoa Môi trường' => [
                'Kỹ thuật môi trường',
                'Quản lý tài nguyên và môi trường',
            ],
            'Khoa Khoa học cơ bản' => [
                'Công nghệ kỹ thuật hoá học',
                'Kỹ thuật hoá học',
                'Kỹ thuật vật liệu',
                'Hoá dược',
                'Ngôn ngữ Anh',
                'Ngôn ngữ Trung Quốc',
            ],
        ];

        foreach ($fields as $fieldName => $majors) {
            $field = Field::firstOrCreate(['name' => $fieldName]);

            foreach ($majors as $majorName) {
                Major::firstOrCreate([
                    'name'     => $majorName,
                    'field_id' => $field->id,
                ]);
            }
        }
    }
}
