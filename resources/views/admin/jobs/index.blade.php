@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="page-head p-4 mb-4">
        <span class="section-eyebrow">Kiểm duyệt tin</span>
        <h2 class="text-dark fw-bold mb-0 mt-1 h3">Duyệt Tin Tuyển Dụng</h2>
        <p class="text-muted mb-0 small">Xét duyệt các tin tuyển dụng do doanh nghiệp gửi lên trước khi hiển thị công khai.</p>
    </div>

    <div class="glass-card p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr class="text-muted small text-uppercase">
                        <th>Doanh nghiệp</th>
                        <th>Tiêu đề</th>
                        <th>Ngày đăng</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($jobs as $job)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="bg-navy-soft rounded-circle d-flex justify-content-center align-items-center me-3" style="width: 40px; height: 40px;">
                                        <i class="fa-solid fa-building text-primary"></i>
                                    </div>
                                    <strong>{{ $job->company->company_name }}</strong>
                                </div>
                            </td>
                            <td>{{ $job->title }}</td>
                            <td class="text-muted small">{{ $job->created_at->vnFormat('d/m/Y') }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('jobs.show', $job->id) }}" target="_blank" class="btn btn-sm btn-outline-primary me-1"><i class="fa-solid fa-eye me-1"></i> Xem</a>
                                <form action="{{ route('admin.jobs.approve', $job->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button class="btn btn-sm btn-success"><i class="fa-solid fa-check me-1"></i> Phê duyệt</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-4 text-muted">Không có tin tuyển dụng nào cần duyệt.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $jobs->links('pagination::bootstrap-5') }}</div>
    </div>
</div>
@endsection