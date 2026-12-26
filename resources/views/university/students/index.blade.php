@extends('layouts.app')

@section('content')
<div class="container py-4">
    {{-- Header --}}
    <div class="page-head p-4 mb-4">
        <span class="section-eyebrow">Quản lý đào tạo</span>
        <h2 class="text-dark fw-bold mb-1 mt-1 h3">Sinh viên theo chuyên ngành</h2>
        <p class="text-muted mb-0">Tổng <strong>{{ $totalStudents }}</strong> sinh viên · {{ $majors->count() }} chuyên ngành đào tạo</p>
    </div>

    {{-- Bộ lọc --}}
    <form action="{{ route('university.students.index') }}" method="GET" class="glass-card p-3 mb-3">
        <div class="row g-2 align-items-center">
            <div class="col-md-5">
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-glass"
                       placeholder="Tìm theo tên, email hoặc mã sinh viên...">
            </div>
            <div class="col-md-5">
                <select name="major_id" class="form-select form-control-glass">
                    <option value="">-- Tất cả chuyên ngành --</option>
                    @foreach($majors as $m)
                        <option value="{{ $m->id }}" {{ request('major_id') == $m->id ? 'selected' : '' }}>
                            {{ $m->name }} ({{ $countsByMajor[$m->id] ?? 0 }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-grid">
                <button type="submit" class="btn btn-primary rounded-pill">Lọc <i class="fa-solid fa-filter ms-1"></i></button>
            </div>
        </div>
    </form>

    {{-- Chip lọc nhanh theo chuyên ngành kèm số lượng --}}
    <div class="d-flex flex-wrap gap-2 mb-4">
        <a href="{{ route('university.students.index') }}"
           class="badge rounded-pill text-decoration-none py-2 px-3 {{ !request('major_id') ? 'bg-primary' : 'bg-navy-soft text-primary border' }}">
            Tất cả <span class="opacity-75">({{ $totalStudents }})</span>
        </a>
        @foreach($majors as $m)
            @php $c = $countsByMajor[$m->id] ?? 0; @endphp
            <a href="{{ route('university.students.index', ['major_id' => $m->id]) }}"
               class="badge rounded-pill text-decoration-none py-2 px-3 {{ request('major_id') == $m->id ? 'bg-primary' : ($c ? 'bg-navy-soft text-primary border' : 'bg-light text-muted border') }}"
               title="{{ $m->name }}">
                {{ $m->name }} <span class="opacity-75">({{ $c }})</span>
            </a>
        @endforeach
    </div>

    {{-- Bảng --}}
    <div class="glass-card p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr class="text-muted small text-uppercase">
                        <th>Họ tên</th>
                        <th>Mã SV</th>
                        <th>Khoa</th>
                        <th>Chuyên ngành</th>
                        <th class="text-center">GPA</th>
                        <th class="text-center">CV</th>
                        <th class="text-center">Đơn ứng tuyển</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($students as $student)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="bg-navy-soft rounded-circle d-flex justify-content-center align-items-center me-3" style="width: 40px; height: 40px;">
                                        <i class="fa-solid fa-user text-primary"></i>
                                    </div>
                                    <div>
                                        <strong class="d-block">{{ $student->full_name ?? $student->user->name }}</strong>
                                        <span class="text-muted small">{{ $student->user->email }}</span>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge bg-navy-soft text-primary border">{{ $student->student_code ?? 'N/A' }}</span></td>
                            <td class="text-muted small">{{ $student->major->field->name ?? '—' }}</td>
                            <td>{{ $student->major->name ?? 'Chưa cập nhật' }}</td>
                            <td class="text-center"><span class="fw-bold {{ $student->gpa >= 3.2 ? 'text-success' : 'text-warning' }}">{{ $student->gpa ?? 'N/A' }}</span></td>
                            <td class="text-center">{{ $student->resumes_count }}</td>
                            <td class="text-center"><span class="badge bg-gold-soft text-gold">{{ $student->applications_count }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                <i class="fa-solid fa-users-slash fa-2x mb-3 d-block"></i>
                                <p class="mb-0">Không có sinh viên nào khớp bộ lọc hiện tại.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">
            {{ $students->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>
@endsection
