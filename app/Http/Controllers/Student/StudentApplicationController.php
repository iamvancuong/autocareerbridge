<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Services\ApplicationService;
use App\Services\NotificationService;

class StudentApplicationController extends Controller
{
    public function withdraw(Application $application, ApplicationService $applications, NotificationService $notifications)
    {
        abort_unless($application->student_id === auth()->user()->student?->id, 403);

        if (! $applications->withdraw($application)) {
            return redirect()->back()->with('error', 'Chỉ rút được hồ sơ đang chờ nhà tuyển dụng phản hồi.');
        }

        $notifications->send(
            $application->job->company->user_id,
            'Ứng viên đã rút hồ sơ',
            auth()->user()->name . " đã rút hồ sơ khỏi vị trí {$application->job->title}.",
            'info',
            route('company.applications.index')
        );

        return redirect()->back()->with('success', 'Đã rút hồ sơ. Nhà tuyển dụng không còn mở được CV của bạn trên hệ thống.');
    }
}
