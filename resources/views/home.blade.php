@extends('layouts.app')

@section('content')
@php
    $soKhoa  = \App\Models\Field::count();
    $soNganh = \App\Models\Major::count();
    $soDN    = \App\Models\Company::whereHas('user', fn($q) => $q->where('is_active', true))->count();
    $soSV    = \App\Models\Student::count();
    // Ảnh minh hoạ phong cách tuyển dụng (nguồn Unsplash, chủ đề kỹ sư/sinh viên).
    $heroImg = 'https://images.unsplash.com/photo-1600880292203-757bb62b4baf?auto=format&fit=crop&w=1000&q=80';
    $whyImg  = 'https://images.unsplash.com/photo-1581091226825-a6a2a5aee158?auto=format&fit=crop&w=900&q=80';
@endphp

<style>
    .hero-bg {
        background-color: #ffffff;
        background-image: radial-gradient(#e6ecf6 1.5px, transparent 1.5px);
        background-size: 34px 34px;
        position: relative;
        overflow: hidden;
    }
    .hero-eyebrow {
        display: inline-flex; align-items: center; gap: .5rem;
        background: rgba(18,58,134,.07); color: var(--humg-navy);
        font-weight: 600; font-size: .82rem;
        padding: .45rem 1rem; border-radius: 999px; border: 1px solid rgba(18,58,134,.14);
    }
    .hero-title { font-weight: 800; line-height: 1.22; letter-spacing: -.5px; }
    .hero-title .ac { color: var(--humg-gold-dark); position: relative; white-space: nowrap; }
    .hero-title .ac::after {
        content: ""; position: absolute; left: 0; right: 0; bottom: -6px; height: 8px;
        background: var(--humg-gold-soft); border-radius: 6px; z-index: -1;
    }
    /* Khung ảnh hero kiểu hình học navy + gold */
    .hero-photo { position: relative; }
    .hero-photo::before {
        content: ""; position: absolute; inset: 18px -18px -18px 24px;
        background: linear-gradient(135deg, var(--humg-navy), var(--humg-blue));
        border-radius: 42% 58% 55% 45% / 55% 48% 52% 45%;
        z-index: 0;
    }
    .hero-photo::after {
        content: ""; position: absolute; width: 120px; height: 120px; right: -14px; top: -14px;
        border: 7px solid var(--humg-gold); border-radius: 50%;
        border-right-color: transparent; border-bottom-color: transparent;
        transform: rotate(25deg); z-index: 3;
    }
    .hero-photo img {
        position: relative; z-index: 2; width: 100%; height: 420px; object-fit: cover;
        border-radius: 46% 54% 56% 44% / 54% 46% 54% 46%;
        box-shadow: 0 24px 60px rgba(13,42,99,.28);
    }
    /* Dải số liệu kiểu "cúp" */
    .stat-item { position: relative; padding: 0 .5rem; }
    .stat-item .num { font-weight: 800; font-size: clamp(1.8rem, 4vw, 2.6rem); color: var(--humg-navy); line-height: 1; }
    .stat-item .lbl { color: var(--text-muted); font-size: .82rem; margin-top: .35rem; }
    .stat-item .laurel { color: var(--humg-gold); opacity: .85; }

    .section-eyebrow { color: var(--humg-gold-dark); font-weight: 700; letter-spacing: 2px; font-size: .78rem; text-transform: uppercase; }
    .evi-num {
        width: 44px; height: 44px; flex: 0 0 44px; border-radius: 12px;
        background: var(--humg-navy); color: #fff; font-weight: 800;
        display: grid; place-items: center; font-size: 1.1rem;
    }
    .cta-band {
        background: linear-gradient(120deg, var(--humg-navy-700), var(--humg-blue));
        border-radius: 28px; color: #fff; position: relative; overflow: hidden;
    }
    .cta-band::after {
        content: ""; position: absolute; right: -40px; bottom: -60px; width: 220px; height: 220px;
        border: 16px solid rgba(231,169,59,.25); border-radius: 50%;
    }
    .hover-lift { transition: transform .3s ease, box-shadow .3s ease; }
    .hover-lift:hover { transform: translateY(-5px); box-shadow: 0 1rem 3rem rgba(13,42,99,.15) !important; }
    @keyframes floatOrb { 0%{transform:translate(0,0)} 50%{transform:translate(0,-10px)} 100%{transform:translate(0,0)} }
</style>

{{-- ===================== HERO ===================== --}}
<section class="hero-bg py-5">
    <div class="container py-4">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <span class="hero-eyebrow mb-4"><i class="fa-solid fa-graduation-cap"></i> Cổng việc làm chính thức — HUMG</span>
                <h1 class="hero-title display-4 text-dark mb-3">
                    Từ giảng đường <span class="text-primary">HUMG</span><br>
                    đến <span class="ac">doanh nghiệp</span>.
                </h1>
                <p class="lead text-muted mb-4" style="max-width: 540px;">
                    Nơi sinh viên Trường Đại học Mỏ - Địa chất tìm việc làm, thực tập đúng ngành — Mỏ, Địa chất, Dầu khí, Trắc địa, Cơ điện, Xây dựng, Môi trường, CNTT và Kinh tế — với hồ sơ được AI chấm điểm và mạng lưới doanh nghiệp đối tác.
                </p>
                <div class="d-flex gap-3 flex-wrap">
                    <a href="{{ route('jobs.index') }}" class="btn btn-primary btn-lg rounded-pill px-4 hover-lift">
                        Khám phá việc làm <i class="fa-solid fa-arrow-right ms-2"></i>
                    </a>
                    @guest
                    <a href="{{ route('register') }}" class="btn btn-gold btn-lg rounded-pill px-4 hover-lift">
                        <i class="fa-solid fa-briefcase me-2"></i>Nhà tuyển dụng
                    </a>
                    @endguest
                </div>
            </div>
            <div class="col-lg-6">
                <div class="hero-photo mx-auto" style="max-width: 460px;">
                    <img src="{{ $heroImg }}" alt="Sinh viên và nhà tuyển dụng HUMG">
                </div>
            </div>
        </div>

        {{-- Dải số liệu --}}
        <div class="row text-center mt-5 pt-3 g-4">
            <div class="col-6 col-lg-3">
                <div class="stat-item"><i class="fa-solid fa-building-columns laurel me-1"></i><span class="num">{{ $soKhoa }}</span>
                    <div class="lbl">Khoa đào tạo</div></div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-item"><span class="num">{{ $soNganh }}</span>
                    <div class="lbl">Ngành đào tạo</div></div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-item"><span class="num">{{ $soDN }}</span><span class="text-gold fw-bold">+</span>
                    <div class="lbl">Doanh nghiệp đối tác</div></div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-item"><span class="num">{{ $soSV }}</span><span class="text-gold fw-bold">+</span>
                    <div class="lbl">Sinh viên tham gia</div></div>
            </div>
        </div>
    </div>
</section>

{{-- ===================== VÌ SAO CHỌN (EVIDENCE) ===================== --}}
<div class="container py-5">
    <div class="row align-items-center g-5">
        <div class="col-lg-6 order-lg-2">
            <div class="position-relative">
                <img src="{{ $whyImg }}" alt="Kỹ sư HUMG" class="img-fluid rounded-4 shadow-lg" style="height: 420px; width: 100%; object-fit: cover;">
                <div class="position-absolute bottom-0 start-0 bg-white p-3 rounded-4 shadow-lg m-3 d-none d-md-block">
                    <div class="d-flex align-items-center gap-3">
                        <div class="bg-gold-soft p-3 rounded-circle text-gold"><i class="fa-solid fa-robot fa-lg"></i></div>
                        <div><h5 class="mb-0 fw-bold text-dark">AI chấm CV</h5><span class="text-muted small">Điểm gợi ý để tham khảo</span></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-6 order-lg-1">
            <span class="section-eyebrow">Vì sao chọn HUMG</span>
            <h2 class="fw-bold text-dark mt-2 mb-4">Một hệ sinh thái việc làm gắn liền với nhà trường</h2>

            <div class="d-flex gap-3 mb-4">
                <div class="evi-num">01</div>
                <div><h5 class="h6 fw-bold text-dark mb-1">Việc làm đúng ngành đào tạo</h5>
                    <p class="text-muted small mb-0">Tin tuyển dụng gắn đúng {{ $soNganh }} ngành của {{ $soKhoa }} khoa — từ Mỏ, Dầu khí, Trắc địa đến CNTT, Kinh tế.</p></div>
            </div>
            <div class="d-flex gap-3 mb-4">
                <div class="evi-num">02</div>
                <div><h5 class="h6 fw-bold text-dark mb-1">AI chấm điểm & gợi ý phù hợp</h5>
                    <p class="text-muted small mb-0">Hệ thống phân tích CV, chấm độ phù hợp với từng vị trí, giúp sinh viên và nhà tuyển dụng tiết kiệm thời gian.</p></div>
            </div>
            <div class="d-flex gap-3">
                <div class="evi-num">03</div>
                <div><h5 class="h6 fw-bold text-dark mb-1">Mạng lưới doanh nghiệp đối tác</h5>
                    <p class="text-muted small mb-0">Nhà trường và doanh nghiệp kết nối trực tiếp, tổ chức workshop và ngày hội việc làm cho sinh viên năm cuối.</p></div>
            </div>
        </div>
    </div>
</div>

{{-- ===================== FEATURED JOBS ===================== --}}
<div class="container pb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <span class="section-eyebrow">Cơ hội mới nhất</span>
            <h2 class="text-dark mb-0 mt-1 h3">Việc làm nổi bật</h2>
        </div>
        <a href="{{ route('jobs.index') }}" class="btn btn-outline-primary rounded-pill">Xem tất cả <i class="fa-solid fa-arrow-right ms-1"></i></a>
    </div>
    <div class="row g-3">
        @foreach($featuredJobs as $job)
        <div class="col-md-4">
            <div class="glass-card p-4 h-100 d-flex flex-column hover-lift">
                <div class="d-flex justify-content-between align-items-start mb-2 gap-2">
                    <h5 class="text-dark h6 mb-0">{{ $job->title }}</h5>
                    <span class="badge bg-navy-soft text-primary border flex-shrink-0">{{ $job->major->name ?? '' }}</span>
                </div>
                <p class="text-muted small mb-1"><i class="fa-solid fa-building me-1 text-gold"></i>{{ $job->company->company_name ?? '' }}</p>
                <p class="text-muted small flex-grow-1">{{ Str::limit($job->plain_description, 80) }}</p>
                <a href="{{ route('jobs.show', $job->id) }}" class="btn btn-sm btn-outline-primary rounded-pill mt-2 align-self-start">Xem chi tiết</a>
            </div>
        </div>
        @endforeach
    </div>
</div>

{{-- ===================== CTA BAND ===================== --}}
<div class="container pb-5">
    <div class="cta-band p-4 p-md-5">
        <div class="row align-items-center g-3 position-relative" style="z-index:1;">
            <div class="col-md-8">
                <h3 class="fw-bold mb-1">Bạn là sinh viên HUMG đang tìm việc?</h3>
                <p class="mb-0 opacity-75">Tạo hồ sơ, tải CV và ứng tuyển vào các vị trí đúng ngành chỉ trong vài phút.</p>
            </div>
            <div class="col-md-4 text-md-end">
                @guest
                <a href="{{ route('register') }}" class="btn btn-gold btn-lg rounded-pill px-4">Đăng ký ngay</a>
                @else
                <a href="{{ route('jobs.index') }}" class="btn btn-gold btn-lg rounded-pill px-4">Tìm việc ngay</a>
                @endguest
            </div>
        </div>
    </div>
</div>

{{-- ===================== WORKSHOPS ===================== --}}
<div class="bg-light py-5" id="workshops" style="border-radius: 24px; margin: 0 12px;">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <span class="section-eyebrow">Sự kiện hướng nghiệp</span>
                <h2 class="text-dark mb-0 mt-1 h3">Workshop & Ngày hội việc làm</h2>
            </div>
            <a href="{{ route('workshops.index') }}" class="btn btn-outline-primary rounded-pill">Xem tất cả <i class="fa-solid fa-arrow-right ms-1"></i></a>
        </div>

        @if($upcomingWorkshops->count())
        <div class="row g-4">
            @foreach($upcomingWorkshops as $ws)
            <div class="col-md-4">
                <div class="glass-card p-4 h-100 d-flex flex-column hover-lift">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="badge bg-navy-soft text-primary border px-3 py-2">
                            <i class="fa-solid fa-calendar me-1"></i>
                            {{ $ws->date ? \Carbon\Carbon::parse($ws->date)->format('d/m/Y') : 'Sắp có' }}
                        </span>
                        <span class="badge bg-gold-soft text-gold">Sắp diễn ra</span>
                    </div>
                    <h5 class="text-dark h6 mb-2">{{ $ws->title }}</h5>
                    <p class="text-muted small flex-grow-1">{{ Str::limit($ws->description, 100) }}</p>
                    <div class="border-top pt-2 mt-2">
                        <span class="text-muted small"><i class="fa-solid fa-school text-primary me-1"></i>{{ $ws->university->university_name ?? '' }}</span>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
        @else
        <div class="text-center py-4 text-muted">
            <i class="fa-solid fa-calendar-plus fa-3x mb-3 d-block opacity-50"></i>
            <p>Chưa có Workshop sắp diễn ra. Hãy quay lại sau!</p>
        </div>
        @endif
    </div>
</div>

<div class="py-4"></div>

@endsection
