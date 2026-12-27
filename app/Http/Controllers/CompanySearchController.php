<?php

namespace App\Http\Controllers;

use App\Models\Collaboration;
use App\Models\Company;
use Illuminate\Http\Request;

class CompanySearchController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');
        $query = Company::query();
        if ($search) {
            $query->where('company_name', 'like', "%{$search}%");
        }
        $companies = $query->get();

        $universityId = auth()->check() && auth()->user()->active_university ? auth()->user()->active_university->id : 0;
        $collabStatuses = [];
        $resendDates = [];   // [company_id => ngày được gửi lại] cho yêu cầu đã bị từ chối
        if ($universityId) {
            Collaboration::where('university_id', $universityId)->get()->each(function ($c) use (&$collabStatuses, &$resendDates) {
                $collabStatuses[$c->company_id] = $c->status;
                if ($c->status === 'rejected') {
                    $resendDates[$c->company_id] = $c->resendAvailableAt();
                }
            });
        }

        return view('companies.index', compact('companies', 'search', 'collabStatuses', 'resendDates'));
    }
}
