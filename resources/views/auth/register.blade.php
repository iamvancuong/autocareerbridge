@extends('layouts.app')
@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-10 col-xl-9">
            <div class="glass-card p-0 overflow-hidden">
                <div class="row g-0">
                    {{-- Panel thương hiệu --}}
                    <div class="col-md-5 auth-brand p-4 p-lg-5 d-flex flex-column justify-content-center"
                         style="background-image: linear-gradient(145deg, rgba(10,36,86,.92), rgba(27,85,189,.82)), url('https://images.unsplash.com/photo-1600880292203-757bb62b4baf?auto=format&fit=crop&w=800&q=80'); background-size: cover; background-position: center;">
                        <img src="{{ asset('images/logo.svg') }}" alt="Auto Career Bridge" width="56" height="56" class="mb-3">
                        <h4 class="fw-bold mb-1">Tham gia Auto Career Bridge</h4>
                        <p class="opacity-75 mb-4">Kết nối nhà trường, sinh viên và doanh nghiệp</p>
                        <ul class="list-unstyled small mb-0" style="position:relative; z-index:1;">
                            <li class="mb-2"><i class="fa-solid fa-user-graduate text-warning me-2"></i><strong>Sinh viên:</strong> tạo CV & ứng tuyển</li>
                            <li class="mb-2"><i class="fa-solid fa-briefcase text-warning me-2"></i><strong>Doanh nghiệp:</strong> đăng tin tuyển dụng</li>
                            <li class="mb-0"><i class="fa-solid fa-building-columns text-warning me-2"></i><strong>Trường:</strong> quản lý & kết nối</li>
                        </ul>
                    </div>
                    {{-- Form --}}
                    <div class="col-md-7 p-4 p-lg-5">
                        <h3 class="text-dark fw-bold mb-1"><i class="fa-solid fa-user-plus text-primary me-2"></i>Đăng ký tài khoản</h3>
                        <p class="text-muted small mb-4">Chỉ mất vài phút để bắt đầu.</p>
                        <form method="POST" action="{{ route('register') }}">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label text-muted">Loại tài khoản</label>
                                <select name="role" class="form-select form-control-glass" required>
                                    <option value="student">Sinh viên</option>
                                    <option value="company">Doanh nghiệp</option>
                                    <option value="university">Trường Đại học</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-muted">Tên tổ chức / Họ tên</label>
                                <input type="text" name="name" class="form-control form-control-glass" required value="{{ old('name') }}">
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-muted">Email</label>
                                <input type="email" name="email" class="form-control form-control-glass" required value="{{ old('email') }}">
                            </div>
                            <div class="row g-3">
                                <div class="col-sm-6 mb-3">
                                    <label class="form-label text-muted">Mật khẩu</label>
                                    <input type="password" name="password" class="form-control form-control-glass" required>
                                </div>
                                <div class="col-sm-6 mb-3">
                                    <label class="form-label text-muted">Xác nhận mật khẩu</label>
                                    <input type="password" name="password_confirmation" class="form-control form-control-glass" required>
                                </div>
                            </div>
                            <div class="alert bg-gold-soft border-0 small text-dark mb-3">
                                <i class="fa-solid fa-circle-info me-2 text-gold"></i>Tài khoản Doanh nghiệp và Trường học cần chờ Admin phê duyệt trước khi sử dụng.
                            </div>
                            <button type="submit" class="btn btn-primary w-100 rounded-pill mb-3">Đăng ký</button>
                            <p class="text-center text-muted small mb-0">Đã có tài khoản? <a href="{{ route('login') }}" class="text-primary fw-semibold">Đăng nhập</a></p>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
