<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Resume;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cổng duy nhất để mở tệp CV. Tệp nằm ở vùng riêng tư, không có URL công khai.
 */
class ResumeFileController extends Controller
{
    public function __invoke(Resume $resume): Response
    {
        abort_unless($this->canView(auth()->user(), $resume), 403, 'Bạn không có quyền xem CV này.');
        abort_unless($resume->fileExists(), 404, 'Không tìm thấy tệp CV.');

        return Storage::disk(Resume::DISK)->response($resume->file_path, $resume->original_name ?: 'cv.pdf', [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** Chỉ chủ CV và doanh nghiệp đang giữ một hồ sơ chưa rút dùng chính CV đó. */
    private function canView(User $user, Resume $resume): bool
    {
        if ($user->role === 'student') {
            return $user->student?->id === $resume->student_id;
        }

        $companyId = $user->active_company?->id;

        return $companyId && Application::active()->where('resume_id', $resume->id)
            ->whereHas('job', fn ($q) => $q->where('company_id', $companyId))
            ->exists();
    }
}
