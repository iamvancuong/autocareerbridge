@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="page-head p-4 mb-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <span class="section-eyebrow">Hợp tác</span>
            <h2 class="text-dark fw-bold mb-0 mt-1 h3">Quản lý Hợp tác</h2>
            <p class="text-muted mb-0 small">Theo dõi và xử lý các yêu cầu hợp tác giữa doanh nghiệp và trường học.</p>
        </div>
        @if(auth()->user()->hasCompanyRole())
            <a href="{{ route('universities.index') }}" class="btn btn-gradient">
                <i class="fa-solid fa-magnifying-glass me-2"></i>Tìm Trường học mới
            </a>
        @elseif(auth()->user()->hasUniversityRole())
            <a href="{{ route('companies.index') }}" class="btn btn-gradient">
                <i class="fa-solid fa-magnifying-glass me-2"></i>Tìm Doanh nghiệp mới
            </a>
        @endif
    </div>

    {{-- Legend --}}
    <div class="d-flex gap-3 mb-3 text-muted small">
        <span><i class="fa-solid fa-arrow-right-from-bracket text-primary me-1"></i> Yêu cầu bạn đã gửi</span>
        <span><i class="fa-solid fa-arrow-right-to-bracket text-success me-1"></i> Yêu cầu bạn nhận được</span>
    </div>

    <div class="glass-card p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr class="text-muted small text-uppercase">
                        <th>Hướng</th>
                        <th>Đối tác</th>
                        <th>Trạng thái</th>
                        <th>Ngày gửi</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($collaborations as $collab)
                        @php
                            // So sánh theo BÊN, không theo vai trò: nhân viên tuyển dụng và giáo vụ
                            // cũng thuộc về doanh nghiệp / trường của họ.
                            $mySide = auth()->user()->hasUniversityRole() ? 'university' : 'company';
                            $iSentThis = $collab->initiator_side === $mySide;
                            // The partner name
                            $partnerName = $mySide === 'university'
                                ? ($collab->company->company_name ?? 'Company')
                                : ($collab->university->university_name ?? 'University');
                            // Can I approve/reject? Only if I'm the RECEIVER and status is pending
                            $canDecide = !$iSentThis && $collab->status === 'pending';
                        @endphp
                        <tr>
                            <td>
                                @if($iSentThis)
                                    <span class="badge bg-navy-soft text-primary border"><i class="fa-solid fa-arrow-right-from-bracket me-1"></i>Đã gửi</span>
                                @else
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success"><i class="fa-solid fa-arrow-right-to-bracket me-1"></i>Nhận được</span>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="bg-navy-soft rounded-circle d-flex justify-content-center align-items-center me-3" style="width: 40px; height: 40px;">
                                        <i class="fa-solid fa-handshake text-primary"></i>
                                    </div>
                                    <strong>{{ $partnerName }}</strong>
                                </div>
                            </td>
                            <td>
                                @if($collab->status == 'pending')
                                    <span class="badge bg-warning text-dark">Chờ duyệt</span>
                                @elseif($collab->status == 'approved')
                                    <span class="badge bg-success">Đã hợp tác</span>
                                @else
                                    <span class="badge bg-danger">Từ chối</span>
                                @endif
                            </td>
                            <td class="text-muted small">{{ $collab->created_at->vnFormat('d/m/Y') }}</td>
                            <td class="text-end text-nowrap">
                                @if($canDecide)
                                    <form action="{{ route('collaborations.update', $collab->id) }}" method="POST" class="d-inline">
                                        @csrf @method('PUT')
                                        <input type="hidden" name="status" value="approved">
                                        <button class="btn btn-sm btn-success me-1"><i class="fa-solid fa-check me-1"></i>Phê duyệt</button>
                                    </form>
                                    <form action="{{ route('collaborations.update', $collab->id) }}" method="POST" class="d-inline">
                                        @csrf @method('PUT')
                                        <input type="hidden" name="status" value="rejected">
                                        <button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-xmark me-1"></i>Từ chối</button>
                                    </form>
                                @elseif($iSentThis && $collab->status === 'pending')
                                    <span class="text-muted small"><i class="fa-solid fa-clock me-1"></i>Đang chờ phản hồi</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-handshake fa-2x mb-2 d-block opacity-50"></i>
                                Chưa có yêu cầu hợp tác nào.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $collaborations->links('pagination::bootstrap-5') }}</div>
    </div>
</div>
@endsection