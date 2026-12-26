@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="page-head p-4 mb-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <span class="section-eyebrow">Duyệt ứng viên</span>
            <h2 class="text-dark fw-bold mb-0 mt-1 h3">Duyệt Ứng viên</h2>
            <p class="text-muted mb-0 small">Xem và đánh giá hồ sơ ứng viên nộp vào tin tuyển dụng của bạn</p>
        </div>
        <div class="btn-group" role="group" aria-label="Sắp xếp danh sách ứng viên">
            <a href="{{ route('company.applications.index', ['sort' => 'newest']) }}"
               class="btn btn-sm {{ $sort === 'newest' ? 'btn-primary' : 'btn-outline-primary' }}">
                <i class="fa-regular fa-clock me-1"></i> Mới nộp nhất
            </a>
            <a href="{{ route('company.applications.index', ['sort' => 'ai_score']) }}"
               class="btn btn-sm {{ $sort === 'ai_score' ? 'btn-primary' : 'btn-outline-primary' }}">
                <i class="fa-solid fa-robot me-1"></i> Điểm AI cao nhất
            </a>
        </div>
    </div>

    <!-- UI Metrics -->
    <div class="row mb-4">
        <div class="col-md-3"><div class="glass-card hover-lift p-3 border-start border-primary border-4 text-dark"><h5>{{ $stats['total'] }}</h5><span class="text-muted small">Tổng ứng viên</span></div></div>
        <div class="col-md-3"><div class="glass-card hover-lift p-3 border-start border-warning border-4 text-dark"><h5>{{ $stats['pending'] }}</h5><span class="text-muted small">Đang chờ duyệt</span></div></div>
        <div class="col-md-3"><div class="glass-card hover-lift p-3 border-start border-success border-4 text-dark"><h5>{{ $stats['accepted'] }}</h5><span class="text-muted small">Đã chấp nhận</span></div></div>
        <div class="col-md-3"><div class="glass-card hover-lift p-3 border-start border-danger border-4 text-dark"><h5>{{ $stats['rejected'] }}</h5><span class="text-muted small">Từ chối</span></div></div>
    </div>

    <!-- Table -->
    <div class="glass-card p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr class="text-muted small text-uppercase">
                        <th>Ứng viên</th>
                        <th>Vị trí ứng tuyển</th>
                        <th>Ngày nộp</th>
                        <th>AI Score</th>
                        <th>Trạng thái</th>
                        <th class="text-end">Chi tiết</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($applications as $app)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="bg-navy-soft rounded-circle d-flex justify-content-center align-items-center me-3" style="width: 40px; height: 40px;">
                                    <i class="fa-solid fa-user text-primary"></i>
                                </div>
                                <div>
                                    <strong class="d-block">{{ $app->student->user->name ?? 'Student' }}</strong>
                                    <span class="text-muted small">{{ $app->student->university->university_name ?? '' }}</span>
                                </div>
                            </div>
                        </td>
                        <td>{{ $app->job->title }}</td>
                        <td class="text-nowrap">
                            {{-- title giữ cả giờ phút để phân biệt các hồ sơ nộp cùng ngày. --}}
                            <span class="text-dark small" title="{{ $app->created_at->format('H:i:s d/m/Y') }}">{{ $app->created_at->format('d/m/Y') }}</span>
                            <small class="text-muted d-block" style="font-size:0.72rem">{{ $app->created_at->diffForHumans() }}</small>
                        </td>
                        <td>
                            @if($app->ai_score)
                                <span class="badge {{ $app->ai_score > 70 ? 'bg-success' : 'bg-warning text-dark' }} p-2"><i class="fa-solid fa-robot me-1"></i>{{ $app->ai_score }}/100</span>
                            @else
                                <span class="badge bg-navy-soft text-muted border p-2">Chưa phân tích</span>
                            @endif
                        </td>
                        <td>
                            @if($app->status == 'pending')
                                <span class="badge bg-warning text-dark">Chờ duyệt</span>
                            @elseif($app->status == 'accepted')
                                <span class="badge bg-success">Chấp nhận</span>
                            @else
                                <span class="badge bg-danger">Từ chối</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <a href="{{ route('company.applications.show', $app->id) }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">Đánh giá CV</a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">Chưa có ứng viên nào nộp đơn.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $applications->links('pagination::bootstrap-5') }}</div>
    </div>
</div>
@endsection