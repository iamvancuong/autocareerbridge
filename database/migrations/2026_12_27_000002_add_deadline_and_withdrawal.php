<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * - jobs.expires_at: ngày cuối cùng còn nhận hồ sơ; để trống nghĩa là không giới hạn.
 * - applications.withdrawn_at: sinh viên rút hồ sơ. Giữ lại bản ghi (thay vì xóa) để
 *   còn dấu vết và để quy tắc "mỗi tin chỉ nộp một lần" vẫn đúng.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jobs', fn (Blueprint $table) => $table->date('expires_at')->nullable()->after('is_approved'));
        Schema::table('applications', fn (Blueprint $table) => $table->timestamp('withdrawn_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('jobs', fn (Blueprint $table) => $table->dropColumn('expires_at'));
        Schema::table('applications', fn (Blueprint $table) => $table->dropColumn('withdrawn_at'));
    }
};
