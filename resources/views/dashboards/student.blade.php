@extends('layouts.app')
@section('content')
<div class="container py-4">
    <div class="page-head p-4 mb-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <span class="section-eyebrow">Bảng điều khiển</span>
            <h2 class="text-dark fw-bold mb-0 mt-1 h3">Xin chào, {{ auth()->user()->name }}</h2>
            <p class="text-muted mb-0 small">Theo dõi tiến trình tìm việc của bạn</p>
        </div>
        <a href="{{ route('student.resumes.index') }}" class="btn btn-primary rounded-pill"><i class="fa-solid fa-file-pdf me-2"></i>Quản lý CV</a>
    </div>

    {{-- Stats --}}
    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="glass-card p-4 hover-lift border-start border-primary border-4">
            <div class="d-flex justify-content-between align-items-center">
                <div><h3 class="text-dark fw-bold mb-0">{{ $stats['total_apps'] }}</h3><span class="text-muted small">Đơn đã nộp</span></div>
                <i class="fa-solid fa-paper-plane fa-2x text-primary opacity-25"></i>
            </div>
        </div></div>
        <div class="col-md-3"><div class="glass-card p-4 hover-lift border-start border-warning border-4">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    {{-- Hiện kèm hạn mức để sinh viên biết còn nộp được bao nhiêu hồ sơ nữa. --}}
                    <h3 class="text-dark fw-bold mb-0">{{ $stats['pending'] }}<span class="text-muted fs-6 fw-normal">/{{ $stats['pending_limit'] }}</span></h3>
                    <span class="text-muted small">Đang chờ xét duyệt</span>
                    @if($stats['pending'] >= $stats['pending_limit'])
                        <div class="badge bg-warning text-dark mt-2" title="Hạn mức được hoàn lại khi nhà tuyển dụng phản hồi một hồ sơ">Đã đạt hạn mức</div>
                    @endif
                </div>
                <i class="fa-solid fa-hourglass-half fa-2x text-warning opacity-25"></i>
            </div>
        </div></div>
        <div class="col-md-3"><div class="glass-card p-4 hover-lift border-start border-success border-4">
            <div class="d-flex justify-content-between align-items-center">
                <div><h3 class="text-dark fw-bold mb-0">{{ $stats['accepted'] }}</h3><span class="text-muted small">Được chấp nhận</span></div>
                <i class="fa-solid fa-circle-check fa-2x text-success opacity-25"></i>
            </div>
        </div></div>
        <div class="col-md-3"><div class="glass-card p-4 hover-lift border-start border-secondary border-4">
            <div class="d-flex justify-content-between align-items-center">
                <div><h3 class="text-dark fw-bold mb-0">{{ $stats['resumes'] }}</h3><span class="text-muted small">CV đã tải lên</span></div>
                <i class="fa-solid fa-file-pdf fa-2x text-secondary opacity-25"></i>
            </div>
        </div></div>
    </div>

    <div class="row g-4">
        {{-- My Applications --}}
        <div class="col-md-7">
            <div class="glass-card p-4">
                <h6 class="text-dark mb-3 fw-semibold">Đơn ứng tuyển của tôi</h6>
                @forelse($applications as $app)
                <div class="py-2 border-bottom border-light">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            {{-- Tin đã bị doanh nghiệp gỡ (soft delete) thì không dựng liên kết vì
                                 trang chi tiết sẽ trả về 404. --}}
                            @if($app->job && !$app->job->trashed())
                            <a href="{{ route('jobs.show', $app->job->id) }}" class="d-block mb-0 text-dark small fw-semibold text-decoration-none hover-primary">{{ $app->job->title }}</a>
                            @else
                            <p class="mb-0 text-muted small fw-semibold fst-italic">{{ $app->job->title ?? 'Tin tuyển dụng' }} (tin đã bị gỡ)</p>
                            @endif
                            <span class="text-muted" style="font-size:0.75rem">{{ $app->job->company->company_name ?? '' }} · {{ $app->created_at->vnFormat('d/m/Y') }}</span>
                        </div>
                        <span class="badge {{ $app->status_badge }}">{{ $app->status_label }}</span>
                    </div>
                    @if($app->status === 'pending' && !$app->withdrawn_at)
                    <form action="{{ route('student.applications.withdraw', $app) }}" method="POST" class="mt-1"
                          onsubmit="return confirm('Rút hồ sơ này? Bạn sẽ KHÔNG nộp lại được vào vị trí này. Hệ thống không thu hồi được CV mà nhà tuyển dụng đã tải về.');">
                        @csrf @method('PUT')
                        <button class="btn btn-sm btn-link text-danger p-0">Rút hồ sơ</button>
                    </form>
                    @endif
                    @if($app->hr_feedback)
                    <div class="mt-2 p-2 bg-light rounded small text-muted border border-info" style="font-size: 0.8rem; white-space: pre-line;">
                        <strong><i class="fa-solid fa-comment-dots text-info me-1"></i>HR Nhận xét:</strong> {{ $app->hr_feedback }}
                    </div>
                    @endif
                </div>
                @empty
                <p class="text-muted text-center py-4 small">Bạn chưa nộp đơn nào. <a href="{{ route('jobs.index') }}">Tìm việc ngay</a></p>
                @endforelse
            </div>
        </div>

        {{-- Suggested Jobs --}}
        <div class="col-md-5">
            <div class="glass-card p-4">
                <h6 class="text-dark mb-3 fw-semibold"><i class="fa-solid fa-star text-warning me-1"></i>Job phù hợp với bạn</h6>
                @forelse($suggestedJobs as $job)
                <div class="py-2 border-bottom border-light">
                    <p class="mb-0 text-dark small fw-semibold">{{ $job->title }}</p>
                    <span class="text-muted" style="font-size:0.75rem">{{ $job->company->company_name ?? '' }}</span>
                    <div class="mt-1"><a href="{{ route('jobs.show', $job->id) }}" class="btn btn-xs btn-outline-primary btn-sm" style="font-size:0.7rem;padding:2px 8px;">Xem</a></div>
                </div>
                @empty
                <p class="text-muted text-center py-3 small">Hãy thêm thông tin ngành học để nhận gợi ý.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection