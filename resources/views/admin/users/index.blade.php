@extends('layouts.app')
@section('content')
<div class="container py-4">
    <div class="page-head p-4 mb-4">
        <span class="section-eyebrow">Duyệt tài khoản</span>
        <h2 class="text-dark fw-bold mb-0 mt-1 h3">Quản lý Tài khoản</h2>
        <p class="text-muted mb-0 small">Phê duyệt tài khoản mới và theo dõi toàn bộ người dùng trong hệ thống.</p>
    </div>
    @if($pendingUsers->count())
    <div class="mb-5">
        {{-- total() đếm trên toàn bộ kết quả; count() chỉ đếm số bản ghi của
             trang hiện tại nên sẽ dừng ở 10 dù còn tài khoản chờ duyệt. --}}
        <h4 class="text-dark mb-3"><i class="fa-solid fa-clock text-warning me-2"></i>Tài khoản Chờ duyệt ({{ $pendingUsers->total() }})</h4>
        <div class="row g-3">
            @foreach($pendingUsers as $user)
            <div class="col-md-4">
                <div class="glass-card hover-lift p-4 border-start border-warning border-4">
                    <h6 class="text-dark mb-1">{{ $user->name }}</h6>
                    <p class="text-muted small mb-1">{{ $user->email }}</p>
                    <span class="badge bg-navy-soft text-primary border mb-3">{{ ucfirst($user->role) }}</span>
                    <div class="d-flex gap-2">
                        <form action="{{ route('admin.users.approve', $user->id) }}" method="POST" class="d-inline">@csrf
                            <button class="btn btn-sm btn-success"><i class="fa-solid fa-check"></i> Duyệt</button>
                        </form>
                        <form action="{{ route('admin.users.reject', $user->id) }}" method="POST" class="d-inline">@csrf
                            <button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-xmark"></i> Từ chối</button>
                        </form>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
        {{-- Thiếu khối này thì từ tài khoản chờ duyệt thứ 11 trở đi sẽ không có
             cách nào bấm tới để phê duyệt. --}}
        @if($pendingUsers->hasPages())
        <div class="mt-3">{{ $pendingUsers->links() }}</div>
        @endif
    </div>
    @endif

    <h4 class="text-dark mb-3">Tất cả Tài khoản</h4>
    <div class="glass-card p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr class="text-muted small text-uppercase">
                        <th>Người dùng</th>
                        <th>Vai trò</th>
                        <th>Trạng thái</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($allUsers as $user)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="bg-navy-soft rounded-circle d-flex justify-content-center align-items-center me-3" style="width: 40px; height: 40px;">
                                    <i class="fa-solid fa-user text-primary"></i>
                                </div>
                                <div>
                                    <strong class="d-block">{{ $user->name }}</strong>
                                    <span class="text-muted small">{{ $user->email }}</span>
                                </div>
                            </div>
                        </td>
                        <td><span class="badge bg-navy-soft text-primary border">{{ ucfirst($user->role) }}</span></td>
                        <td>
                            @if($user->is_active)<span class="badge bg-success">Hoạt động</span>
                            @elseif($user->rejected_at)<span class="badge bg-danger" title="Từ chối lúc {{ $user->rejected_at->vnFormat('H:i d/m/Y') }}">Bị từ chối</span>
                            @else<span class="badge bg-warning text-dark">Chờ duyệt</span>@endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $allUsers->links('pagination::bootstrap-5') }}</div>
    </div>
</div>
@endsection