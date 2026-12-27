# Auto Career Bridge

Nền tảng kết nối cơ hội nghề nghiệp cho sinh viên: **Nhà trường – Sinh viên – Doanh nghiệp** cùng
tham gia một quy trình hợp tác, đăng tin, ứng tuyển và phản hồi kết quả. Xây dựng bằng Laravel 12
(Blade + Bootstrap 5), MySQL 8, có tính năng gợi ý độ phù hợp CV ↔ tin tuyển dụng bằng AI.

> Đây là sản phẩm đồ án tốt nghiệp đang thử nghiệm, **không phải kênh thông tin chính thức** của
> Trường Đại học Mỏ - Địa chất hay doanh nghiệp nào được nhắc tên trong dữ liệu mẫu.

## Cài đặt môi trường phát triển

Cần **Docker Desktop** (chạy MySQL và hộp thư ảo Mailpit) và **PHP 8.2+**.

```bash
docker compose up -d          # MySQL cổng 3307, Mailpit cổng 1025/8025
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link      # để xem được ảnh đại diện (CV lưu riêng tư, không cần)
php artisan serve
```

Nâng cấp từ bản cũ (CV từng lưu ở vùng công khai) thì chạy thêm:

```bash
php artisan migrate
php artisan resumes:secure    # chuyển tệp CV sang storage/app/private
```

| Dịch vụ | Địa chỉ |
|---|---|
| Ứng dụng | http://localhost:8000 |
| Hộp thư Mailpit (xem email hệ thống gửi ra) | http://localhost:8025 |

## Tài khoản demo

Hệ thống hỗ trợ nhiều trường; dữ liệu mẫu tập trung vào **Trường Đại học Mỏ - Địa chất (HUMG)**.
Lệnh `--seed` nạp danh mục **10 khoa / 47 ngành đào tạo thật** của HUMG (theo tuyển sinh 2025) cùng bộ dữ liệu trình diễn: **1 trường
(HUMG), 9 doanh nghiệp** đúng lĩnh vực (mỏ, dầu khí, trắc địa – GIS, xây dựng, môi trường,
CNTT), **27 sinh viên** trải đều các khoa, **24 tin tuyển dụng** (3 tin chờ duyệt) và
**96 hồ sơ ứng tuyển**. Điểm phù hợp trong dữ liệu mẫu do seeder sinh theo công thức,
**không phải kết quả chấm của AI**.
**Mật khẩu của mọi tài khoản là `password`.**

| Vai trò | Email | Ghi chú |
|---|---|---|
| Quản trị viên | `admin@demo.local` | Duyệt tin tuyển dụng và tài khoản tổ chức |
| Doanh nghiệp | `hr.tkv@demo.local` | Còn có: `hr.pvep@`, `hr.pvd@`, `hr.thanglong@`, `hr.coninco@`, `hr.tnmt@`, `hr.fpt@`, `hr.viettel@` |
| Nhân viên tuyển dụng | `ts.tkv@demo.local` | Vai trò phụ `hiring`, dùng chung hồ sơ công ty |
| Trường đại học | `humg@demo.local` | Trường Đại học Mỏ - Địa chất |
| Giáo vụ | `vp.humg@demo.local` | Vai trò phụ `academic_affairs` |
| Sinh viên | `an.nv01@demo.local` | Email sinh theo mẫu `<tên>.<viết tắt><số thứ tự>@demo.local` |

> ⚠️ Dữ liệu demo là **hư cấu hoàn toàn**. Tên trường và doanh nghiệp là tổ chức có
> thật nhằm giúp màn hình demo gần thực tế, nhưng mọi tài khoản, nhân sự, tin tuyển
> dụng và quan hệ hợp tác đều do seeder tự sinh, không phản ánh hoạt động thật của
> các tổ chức đó.

Muốn bật chấm điểm CV bằng AI thì điền `OPENAI_API_KEY` trong `.env`. Để trống
thì hệ thống ghi `ai_score = null` kèm lý do chứ **không bịa ra điểm số**.
OpenAI API là dịch vụ **trả phí theo lượng dùng**; mỗi sinh viên bị giới hạn
`MAX_DAILY_AI_CALLS` lượt chấm một ngày (mặc định 10). Trước khi gửi, hệ thống che
email, số điện thoại, mã sinh viên và họ tên đã đăng ký; các thông tin khác trong CV
(địa chỉ, ngày sinh…) vẫn được gửi đi.

## Kiểm thử

```bash
php artisan test
```

## Giấy phép thành phần bên thứ ba

Hệ thống xây dựng trên [Laravel](https://laravel.com) (giấy phép MIT) cùng các thư viện mã nguồn mở
khai báo trong `composer.json`. OpenAI API là dịch vụ trả phí duy nhất và không bắt buộc.
