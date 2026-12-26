@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="page-head p-4 mb-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <span class="section-eyebrow">Tin tuyển dụng</span>
            <h2 class="text-dark fw-bold mb-0 mt-1 h3">Quản lý Tin Tuyển dụng</h2>
            <p class="text-muted mb-0 small">Đăng, chỉnh sửa và theo dõi trạng thái các tin tuyển dụng</p>
        </div>
        <a href="{{ route('company.jobs.create') }}" class="btn btn-gradient">
            <i class="fa-solid fa-plus me-2"></i>Đăng tin mới
        </a>
    </div>

    <div class="glass-card p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr class="text-muted small text-uppercase">
                        <th>Tiêu đề</th>
                        <th>Ngành</th>
                        <th>Hạn nộp</th>
                        <th>Trạng thái</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($jobs as $job)
                        <tr>
                            <td><strong class="text-dark">{{ $job->title }}</strong></td>
                            <td><span class="badge bg-navy-soft text-primary border">{{ $job->major->name }}</span></td>
                            <td class="text-muted small">{{ $job->expires_at?->format('d/m/Y') ?? 'Không giới hạn' }}</td>
                            <td>
                                @if($job->isExpired())
                                    <span class="badge bg-secondary">Hết hạn</span>
                                @elseif($job->is_approved)
                                    <span class="badge bg-success">Đã duyệt</span>
                                @else
                                    <span class="badge bg-warning text-dark">Chờ duyệt</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('company.jobs.edit', $job->id) }}" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-pen"></i></a>
                                <form action="{{ route('company.jobs.destroy', $job->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Gỡ tin này? Hồ sơ đã nhận vẫn còn trong mục Ứng viên.');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">Bạn chưa đăng tin tuyển dụng nào.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $jobs->links('pagination::bootstrap-5') }}</div>
    </div>
</div>
@endsection