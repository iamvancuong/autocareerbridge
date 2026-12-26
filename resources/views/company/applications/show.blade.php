@extends('layouts.app')

@section('content')
<div class="container py-4">
    <a href="{{ route('company.applications.index') }}" class="text-decoration-none text-muted mb-3 d-inline-block"><i class="fa-solid fa-arrow-left me-2"></i>Quay lại danh sách</a>

    <div class="page-head p-4 mb-4">
        <span class="section-eyebrow">Hồ sơ ứng viên</span>
        <h2 class="text-dark fw-bold mb-0 mt-1 h3">Đánh giá hồ sơ ứng viên</h2>
        <p class="text-muted mb-0 small">Xem chi tiết CV, điểm AI và ra quyết định tuyển dụng</p>
    </div>

    <div class="row g-4">
        <!-- Left: Student Info & AI Review -->
        <div class="col-lg-4">
            <div class="glass-card p-4 text-center mb-4">
                <i class="fa-solid fa-circle-user fa-5x text-primary mb-3"></i>
                <h4 class="text-dark">{{ $application->student->user->name }}</h4>
                <p class="text-muted mb-1"><i class="fa-solid fa-school me-2"></i>{{ $application->student->university->university_name ?? '' }}</p>
                <p class="text-muted mb-3"><i class="fa-solid fa-graduation-cap me-2"></i>{{ $application->student->major->name ?? '' }}</p>
                
                <span class="badge {{ $application->status_badge }} px-3 py-2">{{ $application->status_label }}</span>
            </div>

            <div class="glass-card p-4 border-primary shadow">
                <h5 class="text-primary border-bottom border-secondary pb-2 mb-3"><i class="fa-solid fa-robot me-2"></i>AI Đánh giá CV</h5>
                <div class="text-center mb-3 bg-navy-soft rounded-4 py-3">
                    <h1 class="display-1 fw-bold mb-0 {{ ($application->ai_score ?? 0) > 70 ? 'text-success' : 'text-primary' }}">{{ $application->ai_score ?? '--' }}</h1>
                    <span class="text-muted">/ 100 Điểm</span>
                </div>
                @include('partials.ai-disclaimer')
                <div class="alert mt-3 bg-light text-dark border border-secondary small shadow-sm">
                    {!! nl2br(e($application->ai_review ?? 'Chưa có dữ liệu phân tích từ AI.')) !!}
                </div>
            </div>
            
            <div class="glass-card p-4 mt-4">
                <h5 class="mb-3 text-dark">Quyết định của HR</h5>
                <div class="d-grid gap-2">
                    <form action="{{ route('company.applications.update', $application->id) }}" method="POST" class="d-grid gap-2">
                        @csrf @method('PUT')
                        <div class="mb-3 text-start">
                            <label class="form-label text-muted small">Nhận xét thủ công (HR Feedback):</label>
                            <textarea name="hr_feedback" class="form-control bg-dark text-light border-secondary" rows="3" placeholder="Nhập nhận xét của bạn để sinh viên biết lý do...">{{ $application->hr_feedback }}</textarea>
                        </div>
                        <button type="submit" name="status" value="accepted" class="btn btn-success" {{ $application->status == 'accepted' ? 'disabled' : '' }}><i class="fa-solid fa-check me-2"></i>Chấp nhận (Accept)</button>
                        <button type="submit" name="status" value="rejected" class="btn btn-outline-danger" {{ $application->status == 'rejected' ? 'disabled' : '' }}><i class="fa-solid fa-xmark me-2"></i>Từ chối (Reject)</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Right: PDF Viewer Mock -->
        <div class="col-lg-8">
            <div class="glass-card p-4 h-100 d-flex flex-column">
                <h5 class="border-bottom border-secondary pb-2 mb-4 text-dark"><i class="fa-regular fa-file-pdf text-danger me-2"></i>Hồ sơ ứng viên ({{ $resume->original_name ?? 'không còn tệp' }})</h5>
                
                <div class="bg-light flex-grow-1 rounded d-flex flex-column align-items-center justify-content-center text-muted" style="min-height: 500px; border: 1px dashed #475569;">
                    @if($resume?->fileExists())
                        @if(strtolower(pathinfo($resume->file_path, PATHINFO_EXTENSION)) === 'pdf')
                            <iframe src="{{ route('resumes.file', $resume) }}" title="CV ứng viên" width="100%" height="600px" style="border: none;"></iframe>
                        @else
                            <i class="fa-solid fa-file-word fa-4x mb-3 opacity-50"></i>
                            <p>Trình duyệt không xem trước được tệp Word, vui lòng tải về.</p>
                        @endif
                        <a href="{{ route('resumes.file', $resume) }}" target="_blank" class="btn btn-sm btn-outline-primary mt-3"><i class="fa-solid fa-download me-2"></i>Mở / tải CV</a>
                    @else
                        <i class="fa-solid fa-file-pdf fa-4x mb-3 opacity-50"></i>
                        <p>{{ $resume ? 'Không tìm thấy file CV đính kèm.' : 'Ứng viên đã xóa CV này khỏi hệ thống.' }}</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Nhật ký quyết định.
         Bảng `applications` chỉ giữ trạng thái mới nhất, nên khi chủ doanh nghiệp
         chấp nhận rồi nhân viên tuyển dụng từ chối lại, không có gì cho biết ai
         đã đổi. Bảng này ghi thêm từng lượt để truy được trách nhiệm. --}}
    <div class="glass-card p-4 mt-4">
        <h5 class="text-dark border-bottom border-secondary pb-2 mb-3">
            <i class="fa-solid fa-clock-rotate-left me-2 text-primary"></i>Lịch sử quyết định tuyển dụng
            <span class="badge bg-secondary ms-2">{{ $application->decisions->count() }}</span>
        </h5>

        @if($application->decisions->isEmpty())
            <p class="text-muted small mb-0 py-3 text-center">
                <i class="fa-regular fa-folder-open me-2"></i>Hồ sơ này chưa có quyết định nào được ghi nhận.
            </p>
        @else
        <div class="table-responsive">
            <table class="table table-light table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="text-muted small">Thời điểm</th>
                        <th class="text-muted small">Người quyết định</th>
                        <th class="text-muted small">Vai trò</th>
                        <th class="text-muted small">Thay đổi</th>
                        <th class="text-muted small">Nhận xét kèm theo</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($application->decisions as $decision)
                    <tr>
                        <td class="text-dark small text-nowrap">{{ $decision->created_at->vnFormat('H:i:s d/m/Y') }}</td>
                        <td class="text-dark small">{{ $decision->user->name ?? $decision->decided_by_name ?? 'Không rõ' }}</td>
                        <td class="small">
                            <span class="badge {{ $decision->decided_by_role === 'company' ? 'bg-primary' : 'bg-info text-dark' }}">
                                {{ $decision->role_label }}
                            </span>
                        </td>
                        <td class="small text-nowrap">
                            @if($decision->previous_status && $decision->previous_status !== $decision->status)
                                <span class="text-muted">{{ \App\Models\Application::STATUS_LABELS[$decision->previous_status] ?? $decision->previous_status }}</span>
                                <i class="fa-solid fa-arrow-right mx-1 text-muted" style="font-size:0.7rem"></i>
                            @endif
                            @if($decision->status === 'accepted')
                                <span class="badge bg-success">Chấp nhận</span>
                            @else
                                <span class="badge bg-danger">Từ chối</span>
                            @endif
                        </td>
                        <td class="text-muted small" style="white-space: pre-line;">{{ $decision->hr_feedback ?: '—' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($application->decisions->count() > 1)
        <p class="text-muted small mb-0 mt-3">
            <i class="fa-solid fa-circle-info me-1 text-warning"></i>
            Hồ sơ này đã bị đổi quyết định {{ $application->decisions->count() - 1 }} lần. Trạng thái đang có hiệu lực là quyết định mới nhất ở đầu bảng.
        </p>
        @endif
        @endif
    </div>
</div>
@endsection