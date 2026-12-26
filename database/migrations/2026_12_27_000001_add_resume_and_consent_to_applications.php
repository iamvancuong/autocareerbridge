<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * - resume_id: CV đã dùng tại thời điểm nộp. Trước đây nhà tuyển dụng xem "CV mặc
 *   định hiện tại" nên có thể khác CV mà AI đã chấm.
 * - consented_at: thời điểm sinh viên đồng ý xử lý dữ liệu. Hồ sơ cũ để trống vì
 *   chưa từng có bước xin đồng ý; không điền lùi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->foreignId('resume_id')->nullable()->after('student_id')->constrained()->nullOnDelete();
            $table->timestamp('consented_at')->nullable();
        });

        // Gán CV cho hồ sơ cũ theo đúng quy tắc màn hình cũ đang dùng: CV mặc định,
        // nếu không có thì CV mới nhất.
        DB::table('applications')->select('student_id')->distinct()->pluck('student_id')->each(function ($studentId) {
            $resumeId = DB::table('resumes')->where('student_id', $studentId)
                ->orderByDesc('is_default')->orderByDesc('created_at')->orderByDesc('id')->value('id');

            if ($resumeId) {
                DB::table('applications')->where('student_id', $studentId)->update(['resume_id' => $resumeId]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('resume_id');
            $table->dropColumn('consented_at');
        });
    }
};
