<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Job;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CompanyReportController extends Controller
{
    public function index()
    {
        if (! auth()->user()->hasCompanyRole()) {
            abort(403);
        }
        $company = auth()->user()->active_company;

        // 1. Status Distribution
        $statusCounts = Application::active()->whereHas('job', function ($q) use ($company) {
            $q->where('company_id', $company->id);
        })
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        $statusData = [
            $statusCounts['pending'] ?? 0,
            $statusCounts['reviewed'] ?? 0,
            $statusCounts['accepted'] ?? 0,
            $statusCounts['rejected'] ?? 0,
        ];

        // 2. Applications Over Last 30 Days
        // Gom theo ngày Việt Nam bằng PHP: cột created_at lưu giờ UTC nên DATE() của
        // cơ sở dữ liệu sẽ xếp hồ sơ nộp trước 7 giờ sáng vào ngày hôm trước.
        $firstDay = Carbon::now(config('recruitment.timezone'))->startOfDay()->subDays(29);
        $dailyApps = Application::active()->whereHas('job', function ($q) use ($company) {
            $q->where('company_id', $company->id);
        })
            ->where('created_at', '>=', $firstDay->copy()->utc())
            ->pluck('created_at')
            ->countBy(fn ($createdAt) => $createdAt->vnFormat('Y-m-d'));

        $labels = [];
        $trendData = [];
        for ($i = 0; $i < 30; $i++) {
            $day = $firstDay->copy()->addDays($i);
            $labels[] = $day->format('d/m');
            $trendData[] = $dailyApps[$day->format('Y-m-d')] ?? 0;
        }

        // 3. Top Jobs by Applications
        $topJobs = Job::where('company_id', $company->id)
            ->withCount(['applications' => fn ($q) => $q->active()])
            ->orderBy('applications_count', 'desc')
            ->take(5)
            ->get();

        $jobLabels = $topJobs->pluck('title')->toArray();
        $jobData = $topJobs->pluck('applications_count')->toArray();

        return view('company.reports.index', compact('statusData', 'labels', 'trendData', 'jobLabels', 'jobData'));
    }
}
