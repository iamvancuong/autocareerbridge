@extends('layouts.app')
@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-10 col-xl-9">
            <div class="glass-card p-0 overflow-hidden">
                <div class="row g-0">
                    {{-- Panel thương hiệu --}}
                    <div class="col-md-5 auth-brand p-4 p-lg-5 d-flex flex-column justify-content-center"
                         style="background-image: linear-gradient(145deg, rgba(10,36,86,.92), rgba(27,85,189,.82)), url('https://images.unsplash.com/photo-1521737604893-d14cc237f11d?auto=format&fit=crop&w=800&q=80'); background-size: cover; background-position: center;">
                        <img src="{{ asset('images/logo.svg') }}" alt="Auto Career Bridge" width="56" height="56" class="mb-3">
                        <h4 class="fw-bold mb-1">Auto Career Bridge</h4>
                        <p class="opacity-75 mb-4">Kết nối nhà trường, sinh viên và doanh nghiệp</p>
                        <ul class="list-unstyled small mb-0" style="position:relative; z-index:1;">
                            <li class="mb-2"><i class="fa-solid fa-circle-check text-warning me-2"></i>Việc làm, thực tập đúng ngành đào tạo</li>
                            <li class="mb-2"><i class="fa-solid fa-circle-check text-warning me-2"></i>AI chấm điểm & gợi ý CV phù hợp</li>
                            <li class="mb-0"><i class="fa-solid fa-circle-check text-warning me-2"></i>Kết nối doanh nghiệp đối tác của trường</li>
                        </ul>
                    </div>
                    {{-- Form --}}
                    <div class="col-md-7 p-4 p-lg-5">
                        <h3 class="text-dark fw-bold mb-1"><i class="fa-solid fa-right-to-bracket text-primary me-2"></i>Đăng nhập</h3>
                        <p class="text-muted small mb-4">Chào mừng bạn quay lại.</p>
                        <form method="POST" action="{{ route('login') }}">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label text-muted">Email</label>
                                <input type="email" name="email" class="form-control form-control-glass" required autofocus value="{{ old('email') }}">
                            </div>
                            <div class="mb-4">
                                <label class="form-label text-muted">Mật khẩu</label>
                                <input type="password" name="password" class="form-control form-control-glass" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100 rounded-pill mb-3">Đăng nhập</button>
                            <p class="text-center text-muted small mb-0">Chưa có tài khoản? <a href="{{ route('register') }}" class="text-primary fw-semibold">Đăng ký ngay</a></p>
                        </form>
                        @env('local')
                        <hr class="my-3">
                        <p class="text-muted text-center small mb-2">Demo nhanh (Dev Mode)</p>
                        <div class="d-flex gap-2 flex-wrap justify-content-center">
                            <a href="{{ route('mock.login', ['role' => 'admin']) }}" class="btn btn-sm btn-outline-warning">Admin</a>
                            <a href="{{ route('mock.login', ['role' => 'company']) }}" class="btn btn-sm btn-outline-primary">Company</a>
                            <a href="{{ route('mock.login', ['role' => 'university']) }}" class="btn btn-sm btn-outline-info">University</a>
                            <a href="{{ route('mock.login', ['role' => 'student']) }}" class="btn btn-sm btn-outline-success">Student</a>
                        </div>
                        @endenv
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
