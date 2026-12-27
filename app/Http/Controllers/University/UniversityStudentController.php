<?php

namespace App\Http\Controllers\University;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\Request;

class UniversityStudentController extends Controller
{
    public function index(Request $request)
    {
        $university = auth()->user()->active_university;
        if (! $university) {
            abort(403);
        }

        // Danh sách chuyên ngành của trường (để lọc) — chỉ các ngành trường đào tạo.
        $majors = $university->majors()->orderBy('name')->get();

        // Thống kê số sinh viên theo từng chuyên ngành.
        $countsByMajor = Student::where('university_id', $university->id)
            ->selectRaw('major_id, COUNT(*) as total')
            ->groupBy('major_id')
            ->pluck('total', 'major_id');
        $totalStudents = (int) $countsByMajor->sum();

        $students = Student::where('university_id', $university->id)
            ->when($request->filled('major_id'), fn ($q) => $q->where('major_id', $request->major_id))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = $request->search;
                $q->where(function ($w) use ($term) {
                    $w->where('student_code', 'like', "%{$term}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$term}%")
                            ->orWhere('email', 'like', "%{$term}%"));
                });
            })
            ->with(['user', 'major.field'])
            ->withCount(['resumes', 'applications' => fn ($q) => $q->active()])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('university.students.index', compact(
            'students', 'majors', 'countsByMajor', 'totalStudents'
        ));
    }
}
