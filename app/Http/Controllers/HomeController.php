<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Collaboration;
use App\Models\Job;
use App\Models\Resume;
use App\Models\Student;
use App\Models\Workshop;
use App\Services\ApplicationService;

class HomeController extends Controller
{
    public function index()
    {
        $featuredJobs = Job::with('company', 'major')
            ->open()
            ->latest()
            ->take(3)
            ->get();

        $upcomingWorkshops = Workshop::with('university')
            ->whereNotNull('date')
            ->where('date', '>=', now()->toDateString())
            ->orderBy('date')
            ->take(3)
            ->get();

        return view('home', compact('featuredJobs', 'upcomingWorkshops'));
    }

    public function dashboard()
    {
        $user = auth()->user();

        if ($user->hasCompanyRole() && $user->active_company) {
            $company = $user->active_company;
            $stats = [
                'total_jobs' => Job::where('company_id', $company->id)->count(),
                'pending_jobs' => Job::where('company_id', $company->id)->where('is_approved', false)->count(),
                'total_applications' => Application::active()->whereHas('job', function ($q) use ($company) {
                    $q->where('company_id', $company->id);
                })->count(),
                'collaborations' => Collaboration::where('company_id', $company->id)->where('status', 'approved')->count(),
            ];
            $recentJobs = Job::where('company_id', $company->id)->latest()->take(5)->get();
            $recentApps = Application::active()->whereHas('job', function ($q) use ($company) {
                $q->where('company_id', $company->id);
            })->with('student.user', 'job')->latest()->take(5)->get();

            return view('dashboards.company', compact('stats', 'recentJobs', 'recentApps'));
        }

        if ($user->hasUniversityRole() && $user->active_university) {
            $university = $user->active_university;
            $stats = [
                'students' => Student::where('university_id', $university->id)->count(),
                'collaborations' => Collaboration::where('university_id', $university->id)->where('status', 'approved')->count(),
                'pending_collabs' => Collaboration::where('university_id', $university->id)->where('status', 'pending')->where('initiated_by', 'company')->count(),
                'workshops' => Workshop::where('university_id', $university->id)->count(),
            ];
            $pendingCollabs = Collaboration::where('university_id', $university->id)->where('status', 'pending')->where('initiated_by', 'company')->with('company')->latest()->take(5)->get();
            $upcomingWorkshops = Workshop::where('university_id', $university->id)->whereNotNull('date')->where('date', '>=', now()->toDateString())->orderBy('date')->take(5)->get();

            return view('dashboards.university', compact('stats', 'pendingCollabs', 'upcomingWorkshops'));
        }

        if ($user->role === 'student' && $user->student) {
            $student = $user->student;
            $applications = Application::where('student_id', $student->id)->with('job.company')->latest()->get();
            $stats = [
                'total_apps' => $applications->count(),
                'pending' => $applications->where('status', 'pending')->whereNull('withdrawn_at')->count(),
                'accepted' => $applications->where('status', 'accepted')->count(),
                'resumes' => Resume::where('student_id', $student->id)->count(),
                // Hạn mức hồ sơ được phép chờ cùng lúc, để sinh viên biết còn nộp
                // được bao nhiêu mà không phải đếm thủ công.
                'pending_limit' => app(ApplicationService::class)->pendingLimit(),
            ];
            $suggestedJobs = Job::where('major_id', $student->major_id)->open()->with('company')->latest()->take(5)->get();

            return view('dashboards.student', compact('stats', 'applications', 'suggestedJobs'));
        }

        if ($user->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        return view('dashboard'); // fallback
    }
}
