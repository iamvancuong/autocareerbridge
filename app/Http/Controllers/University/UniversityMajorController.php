<?php

namespace App\Http\Controllers\University;

use App\Http\Controllers\Controller;
use App\Models\Major;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UniversityMajorController extends Controller
{
    // Removed constructor middleware

    public function index()
    {
        if (! auth()->user()->hasUniversityRole()) {
            abort(403, 'Chỉ tài khoản thuộc Trường học mới có quyền truy cập.');
        }

        $university = auth()->user()->active_university;

        if (! $university) {
            return redirect()->route('profile.show')->with('error', 'Vui lòng cập nhật thông tin hồ sơ trường học trước khi quản lý ngành học.');
        }

        $allMajors = Major::all();
        $universityMajors = $university->majors->pluck('id')->toArray();

        return view('university.majors.index', compact('allMajors', 'universityMajors'));
    }

    public function store(Request $request)
    {
        if (! auth()->user()->hasUniversityRole()) {
            abort(403, 'Chỉ tài khoản thuộc Trường học mới có quyền truy cập.');
        }

        $university = auth()->user()->active_university;

        if (! $university) {
            return redirect()->route('profile.show')->with('error', 'Vui lòng cập nhật thông tin hồ sơ trường học trước khi quản lý ngành học.');
        }

        // Không gửi mục nào nghĩa là trường bỏ chọn hết, nên không bắt buộc.
        $data = $request->validate([
            'majors' => 'array',
            'majors.*' => 'integer|exists:majors,id',
        ], [
            'majors.*' => 'Danh sách ngành vừa thay đổi hoặc không hợp lệ. Vui lòng chọn lại.',
        ]);

        // sync() gỡ ngành cũ trước rồi mới thêm ngành mới. Nếu một ngành bị xóa đúng lúc
        // này thì bước thêm sẽ lỗi, nên phải hoàn tác cả phần đã gỡ.
        DB::transaction(fn () => $university->majors()->sync($data['majors'] ?? []));

        return redirect()->back()->with('success', 'Đã cập nhật danh sách chuyên ngành đào tạo.');
    }
}
