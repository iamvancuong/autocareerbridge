<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\University;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function show()
    {
        $user = auth()->user();
        $profile = match ($user->role) {
            'company' => $user->active_company,
            'university' => $user->active_university,
            'student' => $user->student,
            default => null,
        };

        $universities = collect();
        $universityMajors = [];   // [university_id => [{id, name}, ...]] cho dropdown ngành phụ thuộc trường
        if ($user->role === 'student') {
            // HUMG đứng đầu danh sách; mỗi trường chỉ kèm đúng các ngành mình đào tạo
            // (pivot major_university) để sinh viên không chọn nhầm ngành ngoài trường.
            $universities = University::with(['majors' => fn ($q) => $q->orderBy('name')])
                ->orderBy('id')
                ->get();
            foreach ($universities as $uni) {
                $universityMajors[$uni->id] = $uni->majors
                    ->map(fn ($m) => ['id' => $m->id, 'name' => $m->name])
                    ->values();
            }
        }

        return view('profile.show', compact('user', 'profile', 'universities', 'universityMajors'));
    }

    public function update(Request $request)
    {
        $user = auth()->user();
        $request->validate([
            'name' => 'required|string|max:255',
            'avatar' => 'nullable|image|max:2048',
        ] + $this->roleRules($user->role));

        $user->update(['name' => $request->name]);

        if ($request->hasFile('avatar')) {
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }
            $path = $request->file('avatar')->store('avatars', 'public');
            $user->update(['avatar' => $path]);
        }

        // Chỉ tài khoản CHỦ tổ chức được sửa hồ sơ tổ chức. Nhân viên tuyển dụng và
        // giáo vụ chỉ đổi được tên và ảnh của chính mình.
        if ($user->role === 'company' && $user->active_company) {
            $user->active_company->update([
                'company_name' => $request->input('org_name', $user->active_company->company_name),
                'description' => $request->input('description'),
                'address' => $request->input('address'),
            ]);
        } elseif ($user->role === 'university' && $user->active_university) {
            $user->active_university->update([
                'university_name' => $request->input('org_name', $user->active_university->university_name),
                'description' => $request->input('description'),
                'address' => $request->input('address'),
            ]);
        } elseif ($user->role === 'student') {
            Student::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'university_id' => $request->input('university_id'),
                    'major_id' => $request->input('major_id'),
                    'student_code' => $request->input('student_code'),
                    'gpa' => $request->input('gpa'),
                ]
            );
        }

        return redirect()->back()->with('success', 'Cập nhật thông tin thành công!');
    }

    /** Quy tắc kiểm tra riêng theo vai trò. */
    private function roleRules(string $role): array
    {
        return match ($role) {
            'company', 'university' => [
                'org_name' => 'required|string|max:255',
                'address' => 'nullable|string|max:255',
                'description' => 'nullable|string|max:5000',
            ],
            'student' => [
                'university_id' => 'required|exists:universities,id',
                'major_id' => 'required|exists:majors,id',
                'student_code' => 'required|string|max:255',
                'gpa' => 'nullable|numeric|between:0,4',
            ],
            default => [],
        };
    }
}
