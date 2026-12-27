@extends('layouts.app')
@section('content')
<div class="container py-4">
    <div class="page-head p-4 mb-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <span class="section-eyebrow">Tài khoản giáo vụ</span>
            <h2 class="text-dark fw-bold mb-0 mt-1 h3">Quản lý Giáo vụ</h2>
            <p class="text-muted mb-0 small">Tạo và quản lý tài khoản giáo vụ của trường.</p>
        </div>
        <button class="btn btn-gradient" data-bs-toggle="modal" data-bs-target="#addModal">
            <i class="fa-solid fa-plus me-2"></i>Thêm Giáo vụ
        </button>
    </div>

    <div class="glass-card p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr class="text-muted small text-uppercase">
                        <th>Giáo vụ</th>
                        <th>Phòng ban</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($staff as $s)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="bg-navy-soft rounded-circle d-flex justify-content-center align-items-center me-3" style="width: 40px; height: 40px;">
                                    <i class="fa-solid fa-user-tie text-primary"></i>
                                </div>
                                <div>
                                    <strong class="d-block">{{ $s->user->name ?? 'N/A' }}</strong>
                                    <span class="text-muted small">{{ $s->user->email ?? 'N/A' }}</span>
                                </div>
                            </div>
                        </td>
                        <td>{{ $s->department }}</td>
                        <td class="text-end">
                            <form action="{{ route('university.academic_affairs.destroy', $s->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Bạn có chắc muốn xóa giáo vụ này?');">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="3" class="text-center py-4 text-muted">Chưa có giáo vụ nào được thêm.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $staff->links('pagination::bootstrap-5') }}</div>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content glass-card">
            <form action="{{ route('university.academic_affairs.store') }}" method="POST">
                @csrf
                <div class="modal-header border-bottom border-secondary">
                    <h5 class="modal-title text-dark">Thêm Tài khoản Giáo vụ</h5>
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
                        <input type="password" name="password" class="form-control form-control-glass" required minlength="8">
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-dark">Phòng ban (Ví dụ: Phòng CTSV)</label>
                        <input type="text" name="department" class="form-control form-control-glass" required>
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