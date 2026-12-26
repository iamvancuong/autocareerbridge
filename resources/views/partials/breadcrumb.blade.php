@php
    // Breadcrumb tự suy từ các đoạn URL. Chỉ "Trang chủ" là liên kết; các đoạn trung
    // gian (company, university, admin...) hiển thị dạng chữ để tránh dẫn tới 404.
    $segments = request()->segments();
    $labels = [
        'jobs' => 'Việc làm', 'companies' => 'Doanh nghiệp', 'universities' => 'Trường đại học',
        'workshops' => 'Sự kiện', 'notifications' => 'Thông báo', 'collaborations' => 'Hợp tác',
        'profile' => 'Hồ sơ', 'dashboard' => 'Bảng điều khiển', 'login' => 'Đăng nhập', 'register' => 'Đăng ký',
        'admin' => 'Quản trị', 'users' => 'Tài khoản', 'catalog' => 'Danh mục ngành',
        'company' => 'Doanh nghiệp', 'applications' => 'Ứng viên', 'hirings' => 'Nhân sự HR', 'reports' => 'Báo cáo',
        'university' => 'Trường', 'students' => 'Sinh viên', 'majors' => 'Ngành đào tạo', 'academic_affairs' => 'Giáo vụ',
        'student' => 'Sinh viên', 'resumes' => 'Quản lý CV',
        'create' => 'Tạo mới', 'edit' => 'Chỉnh sửa', 'show' => 'Chi tiết',
    ];
@endphp
@if(count($segments))
<nav aria-label="breadcrumb" class="bg-white border-bottom">
    <div class="container py-2">
        <ol class="breadcrumb mb-0 small">
            <li class="breadcrumb-item">
                <a href="{{ url('/') }}" class="text-decoration-none text-primary"><i class="fa-solid fa-house me-1"></i>Trang chủ</a>
            </li>
            @foreach($segments as $i => $seg)
                @php
                    $isLast = $i === count($segments) - 1;
                    $label  = $labels[$seg] ?? (is_numeric($seg) ? 'Chi tiết' : ucfirst($seg));
                @endphp
                <li class="breadcrumb-item {{ $isLast ? 'active fw-semibold text-dark' : 'text-muted' }}"
                    @if($isLast) aria-current="page" @endif>{{ $label }}</li>
            @endforeach
        </ol>
    </div>
</nav>
@endif
