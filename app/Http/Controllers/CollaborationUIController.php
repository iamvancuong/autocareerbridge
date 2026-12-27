<?php

namespace App\Http\Controllers;

use App\Models\Collaboration;
use App\Models\Company;
use App\Models\University;
use App\Services\CollaborationService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CollaborationUIController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        if ($user->hasCompanyRole() && $user->active_company) {
            $collaborations = Collaboration::where('company_id', $user->active_company->id)->with('university')->latest()->paginate(10);
        } elseif ($user->hasUniversityRole() && $user->active_university) {
            $collaborations = Collaboration::where('university_id', $user->active_university->id)->with('company')->latest()->paginate(10);
        } else {
            $collaborations = Collaboration::where('id', 0)->paginate(10);
        }

        return view('collaborations.index', compact('collaborations'));
    }

    public function store(Request $request, CollaborationService $service, NotificationService $notifService)
    {
        $user = Auth::user();

        if ($user->hasCompanyRole()) {
            // Company gửi cho University
            $request->validate(['university_id' => 'required|exists:universities,id']);
            $company = $user->active_company;
            $university = University::findOrFail($request->university_id);
            $targetUserId = $university->user_id;
            $senderName = $company->company_name;
        } elseif ($user->hasUniversityRole()) {
            // University gửi cho Company
            $request->validate(['company_id' => 'required|exists:companies,id']);
            $university = $user->active_university;
            $company = Company::findOrFail($request->company_id);
            $targetUserId = $company->user_id;
            $senderName = $university->university_name;
        } else {
            return redirect()->back()->with('error', 'Bạn không có quyền gửi yêu cầu hợp tác.');
        }

        try {
            $service->sendRequest($company, $university, $user->hasCompanyRole() ? 'company' : 'university');
            $notifService->send($targetUserId, 'Yêu cầu hợp tác mới', "{$senderName} vừa gửi yêu cầu hợp tác cho bạn.", 'info', route('collaborations.index'));

            return redirect()->back()->with('success', 'Đã gửi yêu cầu hợp tác thành công!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function update(Request $request, $id, CollaborationService $service, NotificationService $notifService)
    {
        $request->validate(['status' => 'required|in:approved,rejected']);
        $collaboration = Collaboration::findOrFail($id);
        $user = Auth::user();

        // Chỉ bên liên quan tới quan hệ hợp tác này mới được duyệt/từ chối (chống IDOR).
        $ownsAsCompany = $user->hasCompanyRole() && $user->active_company
            && $collaboration->company_id === $user->active_company->id;
        $ownsAsUniversity = $user->hasUniversityRole() && $user->active_university
            && $collaboration->university_id === $user->active_university->id;
        abort_unless($ownsAsCompany || $ownsAsUniversity, 403);

        // Chỉ bên NHẬN được quyết định; nếu không, bên gửi có thể tự duyệt cho mình.
        $mySide = $ownsAsCompany ? 'company' : 'university';
        abort_if($collaboration->initiator_side === $mySide, 403, 'Chỉ bên nhận yêu cầu mới được duyệt hoặc từ chối.');

        $approved = $request->status === 'approved';

        try {
            $approved ? $service->approveRequest($collaboration) : $service->rejectRequest($collaboration);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        // Báo cho bên đã gửi yêu cầu
        $initiatorUserId = $collaboration->initiator_side === 'company'
            ? $collaboration->company->user_id
            : $collaboration->university->user_id;
        $deciderName = $mySide === 'company' ? $user->active_company->company_name : $user->active_university->university_name;

        $notifService->send(
            $initiatorUserId,
            $approved ? 'Yêu cầu hợp tác đã được duyệt' : 'Yêu cầu hợp tác bị từ chối',
            $approved
                ? "{$deciderName} đã chấp nhận yêu cầu hợp tác của bạn."
                : "{$deciderName} đã từ chối yêu cầu hợp tác của bạn.",
            $approved ? 'success' : 'danger',
            route('collaborations.index')
        );

        return redirect()->back()->with('success', $approved ? 'Đã phê duyệt yêu cầu.' : 'Đã từ chối yêu cầu.');
    }
}
