@extends('layouts.app')
@section('content')
<div class="container py-4">
    <div class="page-head p-4 mb-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <span class="section-eyebrow">Nhân sự tuyển dụng</span>
            <h2 class="text-dark fw-bold mb-0 mt-1 h3">Quản lý Nhân sự (HR)</h2>
            <p class="text-muted mb-0 small">Thêm và quản lý tài khoản nhân sự tuyển dụng của doanh nghiệp</p>
        </div>
        <button class="btn btn-gradient" data-bs-toggle="modal" data-bs-target="#addModal">
            <i class="fa-solid fa-plus me-2"></i>Thêm Nhân sự
        </button>
    </div>

    <div class="glass-card p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr class="text-muted small text-uppercase">
                        <th>Nhân sự</th>
                        <th>Vị trí</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($hirings as $hr)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="bg-navy-soft rounded-circle d-flex justify-content-center align-items-center me-3" style="width: 40px; height: 40px;">
                                    <i class="fa-solid fa-user-tie text-primary"></i>
                                </div>
                                <div>
                                    <strong class="d-block">{{ $hr->user->name ?? 'N/A' }}</strong>
                                    <span class="text-muted small">{{ $hr->user->email ?? 'N/A' }}</span>
                                </div>
                            </div>
                        </td>
                        <td>{{ $hr->position }}</td>
                        <td class="text-end">
                            <form action="{{ route('company.hirings.destroy', $hr->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Bạn có chắc muốn xóa nhân sự này?');">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="3" class="text-center py-4 text-muted">Chưa có nhân sự nào được thêm.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $hirings->links('pagination::bootstrap-5') }}</div>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content glass-card">
            <form action="{{ route('company.hirings.store') }}" method="POST">
                @csrf
                <div class="modal-header border-bottom border-secondary">
                    <h5 class="modal-title text-dark">Thêm Nhân sự HR</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label text-dark">Họ và tên</label>
                        <input type="text" name="name" class="form-control form-control-glass" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-dark">Email đăng nhập</label>
                        <input type="email" name="email" class="form-control form-control-glass" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-dark">Mật khẩu</label>
                        <input type="password" name="password" class="form-control form-control-glass" required minlength="6">
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-dark">Vị trí (Ví dụ: Chuyên viên Tuyển dụng)</label>
                        <input type="text" name="position" class="form-control form-control-glass" required>
                    </div>
                </div>
                <div class="modal-footer border-top border-secondary">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary">Thêm mới</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection