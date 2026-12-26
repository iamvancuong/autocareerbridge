@extends('layouts.app')

@section('content')
<div class="container py-4">
    {{-- Header --}}
    <div class="page-head p-4 mb-4">
        <span class="section-eyebrow">Cơ hội nghề nghiệp</span>
        <h1 class="text-dark fw-bold mb-1 mt-1 h3">Danh sách việc làm</h1>
        <p class="text-muted mb-0">Các vị trí đang tuyển từ doanh nghiệp đối tác của Trường Đại học Mỏ - Địa chất</p>
    </div>

    {{-- Bộ lọc --}}
    <div class="glass-card p-3 mb-4">
        <form action="{{ route('jobs.index') }}" method="GET" class="row g-2 align-items-center">
            <div class="col-md-6">
                <input type="text" name="search" class="form-control form-control-glass" placeholder="Tìm kiếm công việc..." value="{{ request('search') }}">
            </div>
            <div class="col-md-4">
                <select name="major_id" class="form-select form-control-glass">
                    <option value="">-- Tất cả ngành học --</option>
                    @foreach($majors as $major)
                        <option value="{{ $major->id }}" {{ request('major_id') == $major->id ? 'selected' : '' }}>
                            {{ $major->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-grid">
                <button type="submit" class="btn btn-primary rounded-pill">Tìm kiếm <i class="fa-solid fa-search ms-1"></i></button>
            </div>
        </form>
    </div>

    {{-- Danh sách --}}
    <div class="row g-4">
        @forelse($jobs as $job)
            @php $isMatch = isset($studentMajorIdForView) && $job->major_id == $studentMajorIdForView; @endphp
            <div class="col-md-6 col-lg-4">
                <div class="glass-card p-4 h-100 d-flex flex-column hover-lift">
                    {{-- Hàng nhãn trạng thái (không chen ngang tiêu đề) --}}
                    <div class="d-flex align-items-center gap-2 mb-3 flex-wrap">
                        <span class="badge rounded-pill bg-navy-soft text-primary border">{{ $job->major->name ?? '—' }}</span>
                        @if(isset($partnerCompanyIds) && in_array($job->company_id, $partnerCompanyIds))
                            <span class="badge rounded-pill bg-gold-soft text-gold"><i class="fa-solid fa-handshake me-1"></i>Đối tác trường</span>
                        @endif
                        @if($isMatch)
                            <span class="badge rounded-pill bg-success-subtle text-success border border-success"><i class="fa-solid fa-star me-1"></i>Phù hợp</span>
                        @endif
                    </div>

                    <h3 class="h5 fw-bold text-dark mb-2 clamp-2" style="min-height:2.7em;">{{ $job->title }}</h3>
                    <p class="text-muted small mb-2"><i class="fa-solid fa-building me-2 text-gold"></i>{{ $job->company->company_name ?? 'Doanh nghiệp' }}</p>
                    @if($job->expires_at)
                        <p class="text-muted small mb-2"><i class="fa-regular fa-calendar me-2 text-gold"></i>Hạn nộp: {{ $job->expires_at->format('d/m/Y') }}</p>
                    @endif
                    <p class="text-muted small flex-grow-1 clamp-3">{{ Str::limit($job->plain_description, 120) }}</p>

                    <a href="{{ route('jobs.show', $job->id) }}" class="btn btn-outline-primary w-100 rounded-pill mt-2">
                        Xem chi tiết <i class="fa-solid fa-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="glass-card text-center py-5 text-muted">
                    <i class="fa-solid fa-folder-open fa-3x mb-3 opacity-50"></i>
                    <h5 class="text-dark">Không tìm thấy công việc nào phù hợp!</h5>
                    <p class="mb-0 small">Thử bỏ bớt bộ lọc hoặc tìm với từ khoá khác.</p>
                </div>
            </div>
        @endforelse
    </div>

    @if(method_exists($jobs, 'links'))
        <div class="mt-4">{{ $jobs->links('pagination::bootstrap-5') }}</div>
    @endif
</div>
@endsection
