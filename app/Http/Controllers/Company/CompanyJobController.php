<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Job;
use App\Models\Major;
use Illuminate\Http\Request;
use Mews\Purifier\Facades\Purifier;

class CompanyJobController extends Controller
{
    public function index()
    {
        $company = auth()->user()->active_company;
        if (! $company) {
            return redirect()->back()->with('error', 'Không tìm thấy thông tin doanh nghiệp.');
        }

        $jobs = Job::where('company_id', $company->id)->with('major')->latest()->paginate(10);

        return view('company.jobs.index', compact('jobs'));
    }

    public function create()
    {
        $majors = Major::all();

        return view('company.jobs.create', compact('majors'));
    }

    public function store(Request $request)
    {
        // Lọc HTML TRƯỚC khi kiểm tra: nếu người dùng chỉ gõ khoảng trắng thì
        // CKEditor vẫn gửi lên "<p>&nbsp;</p>", qua bộ lọc sẽ thành chuỗi rỗng
        // và rule `required` mới bắt được.
        $this->purifyRichTextInput($request);

        $request->validate([
            'title' => 'required|string|max:255',
            'major_id' => 'required|exists:majors,id',
            'description' => 'required|string',
            'requirements' => 'required|string',
            'expires_at' => 'nullable|date|after_or_equal:'.Job::today(),
        ], $this->messages());

        $company = auth()->user()->active_company;

        Job::create([
            'company_id' => $company->id,
            'major_id' => $request->major_id,
            'title' => $request->title,
            'description' => $request->description,
            'requirements' => $request->requirements,
            'expires_at' => $request->expires_at,
            'is_approved' => false, // Require admin approval
        ]);

        return redirect()->route('company.jobs.index')->with('success', 'Đăng tin thành công. Vui lòng chờ Admin duyệt!');
    }

    public function edit(Job $job)
    {
        if ($job->company_id !== auth()->user()->active_company->id) {
            abort(403);
        }
        $majors = Major::all();

        return view('company.jobs.edit', compact('job', 'majors'));
    }

    public function update(Request $request, Job $job)
    {
        if ($job->company_id !== auth()->user()->active_company->id) {
            abort(403);
        }

        $this->purifyRichTextInput($request);

        $request->validate([
            'title' => 'required|string|max:255',
            'major_id' => 'required|exists:majors,id',
            'description' => 'required|string',
            'requirements' => 'required|string',
            // Giữ nguyên hạn cũ thì cho qua, để tin quá hạn vẫn sửa được nội dung khác.
            'expires_at' => $request->input('expires_at') === $job->expires_at?->toDateString()
                ? 'nullable|date'
                : 'nullable|date|after_or_equal:'.Job::today(),
        ], $this->messages());

        $job->update([
            'title' => $request->title,
            'major_id' => $request->major_id,
            'description' => $request->description,
            'requirements' => $request->requirements,
            'expires_at' => $request->expires_at,
            'is_approved' => false, // Reset approval on edit
        ]);

        return redirect()->route('company.jobs.index')->with('success', 'Cập nhật tin thành công. Đang chờ duyệt lại!');
    }

    private function messages(): array
    {
        return ['expires_at.after_or_equal' => 'Hạn nộp phải từ hôm nay trở đi.'];
    }

    /**
     * Làm sạch HTML do CKEditor gửi lên, ngay trên request.
     *
     * Nội dung này về sau được in ra bằng {!! !!} (không escape) nên bắt buộc
     * phải lọc ở tầng máy chủ: người dùng hoàn toàn có thể bỏ qua giao diện
     * editor và POST thẳng mã độc. Cấu hình bộ lọc: config/purifier.php.
     */
    private function purifyRichTextInput(Request $request): void
    {
        foreach (['description', 'requirements'] as $field) {
            $request->merge([
                $field => trim(Purifier::clean($request->input($field) ?? '', 'job_content')),
            ]);
        }
    }

    public function destroy(Job $job)
    {
        if ($job->company_id !== auth()->user()->active_company->id) {
            abort(403);
        }
        $job->delete();

        return redirect()->route('company.jobs.index')->with('success', 'Đã xóa tin tuyển dụng.');
    }
}
