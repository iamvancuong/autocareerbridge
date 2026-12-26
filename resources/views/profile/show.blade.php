@extends('layouts.app')
@section('content')
<div class="container py-4">
    <div class="row g-4">
        <div class="col-md-4">
            <div class="glass-card p-4 text-center">
                @if(auth()->user()->avatar)
                    <img src="{{ Storage::url(auth()->user()->avatar) }}" alt="Avatar" class="rounded-circle mb-3 object-fit-cover shadow-sm border border-2 border-primary" style="width: 120px; height: 120px;">
                @else
                    <i class="fa-solid fa-circle-user fa-5x text-primary mb-3"></i>
                @endif
                <h4 class="text-dark">{{ auth()->user()->name }}</h4>
                <span class="badge bg-primary">{{ ucfirst(auth()->user()->role) }}</span>
                <p class="text-muted mt-2 small">{{ auth()->user()->email }}</p>
            </div>
        </div>
        <div class="col-md-8">
            <div class="glass-card p-4">
                <h5 class="text-dark border-bottom border-secondary pb-2 mb-4">Cập nhật thông tin</h5>
                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
                    @csrf @method('PUT')
                    <div class="mb-3">
                        <label class="form-label text-muted">Tên</label>
                        <input type="text" name="name" class="form-control form-control-glass" value="{{ auth()->user()->name }}" required>
                    </div>
                    @if(in_array(auth()->user()->role, ['company', 'university']))
                    <div class="mb-3">
                        <label class="form-label text-muted">Tên Tổ chức / Trường</label>
                        <input type="text" name="org_name" class="form-control form-control-glass" required
                            value="{{ $profile->company_name ?? $profile->university_name ?? '' }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted">Địa chỉ</label>
                        <input type="text" name="address" class="form-control form-control-glass" value="{{ $profile->address ?? '' }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted">Mô tả</label>
                        <textarea name="description" rows="4" class="form-control form-control-glass">{{ $profile->description ?? '' }}</textarea>
                    </div>
                    @elseif(auth()->user()->role === 'student')
                    @php
                        // Mặc định chọn HUMG (trường đầu danh sách) nếu sinh viên chưa chọn trường.
                        $selectedUni = $profile->university_id ?? optional($universities->first())->id;
                        $selectedMajor = $profile->major_id ?? null;
                    @endphp
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label text-muted">Trường Đại học</label>
                            <select name="university_id" id="university_select" class="form-select form-control-glass" required>
                                <option value="">-- Chọn trường học --</option>
                                @foreach($universities as $uni)
                                    <option value="{{ $uni->id }}" {{ $selectedUni == $uni->id ? 'selected' : '' }}>{{ $uni->university_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted">Chuyên ngành</label>
                            <select name="major_id" id="major_select" class="form-select form-control-glass"
                                data-selected="{{ $selectedMajor }}" required>
                                <option value="">-- Chọn chuyên ngành --</option>
                                {{-- Nạp sẵn ngành của trường đang chọn (lọc theo trường) --}}
                                @foreach(($universityMajors[$selectedUni] ?? []) as $major)
                                    <option value="{{ $major['id'] }}" {{ $selectedMajor == $major['id'] ? 'selected' : '' }}>{{ $major['name'] }}</option>
                                @endforeach
                            </select>
                            <small class="text-muted">Chỉ hiển thị các ngành do trường đã chọn đào tạo.</small>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label text-muted">Mã sinh viên</label>
                            <input type="text" name="student_code" class="form-control form-control-glass" required value="{{ $profile->student_code ?? '' }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted">GPA</label>
                            <input type="number" step="0.01" max="4.0" min="0" name="gpa" class="form-control form-control-glass" value="{{ $profile->gpa ?? '' }}">
                        </div>
                    </div>
                    @endif
                    <div class="mb-4">
                        <label class="form-label text-muted">Ảnh đại diện (Avatar)</label>
                        <input type="file" name="avatar" class="form-control form-control-glass" accept="image/*">
                    </div>
                    <button type="submit" class="btn btn-gradient">Lưu thay đổi</button>
                </form>
            </div>
        </div>
    </div>
</div>

@if(auth()->user()->role === 'student')
<script>
    // Lọc chuyên ngành theo trường đã chọn (chỉ hiện ngành trường đó đào tạo).
    (function () {
        const universityMajors = @json($universityMajors);
        const uniSelect = document.getElementById('university_select');
        const majorSelect = document.getElementById('major_select');
        if (!uniSelect || !majorSelect) return;

        function renderMajors(preserveSelected) {
            const uniId = uniSelect.value;
            const current = preserveSelected ? (majorSelect.dataset.selected || '') : '';
            const list = universityMajors[uniId] || [];
            majorSelect.innerHTML = '<option value="">-- Chọn chuyên ngành --</option>';
            list.forEach(function (m) {
                const opt = document.createElement('option');
                opt.value = m.id;
                opt.textContent = m.name;
                if (String(current) === String(m.id)) opt.selected = true;
                majorSelect.appendChild(opt);
            });
        }

        uniSelect.addEventListener('change', function () {
            majorSelect.dataset.selected = '';
            renderMajors(false);
        });
    })();
</script>
@endif
@endsection