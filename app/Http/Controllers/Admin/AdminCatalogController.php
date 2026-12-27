<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Field;
use App\Models\Major;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminCatalogController extends Controller
{
    public function fields()
    {
        $fields = Field::withCount('majors')->get();
        $majors = Major::with('field')->get();

        return view('admin.catalog.index', compact('fields', 'majors'));
    }

    public function storeField(Request $request)
    {
        $request->validate(['name' => 'required|string|max:255']);
        Field::create(['name' => $request->name]);

        return redirect()->back()->with('success', 'Đã thêm Lĩnh vực!');
    }

    /**
     * Khóa ngoại của danh mục được khai báo xóa lan truyền, nên xóa một lĩnh vực sẽ kéo
     * theo ngành, sinh viên, tin tuyển dụng và hồ sơ. Vì vậy chỉ cho xóa khi chưa được dùng.
     *
     * Khóa dòng trước khi kiểm tra để bản ghi con không thể chen vào giữa lúc kiểm tra và xóa.
     */
    public function destroyField(Field $field)
    {
        $deleted = DB::transaction(function () use ($field) {
            Field::whereKey($field->id)->lockForUpdate()->first();
            if ($field->majors()->exists()) {
                return false;
            }

            $field->delete();

            return true;
        });

        return $deleted
            ? redirect()->back()->with('success', 'Đã xóa Lĩnh vực.')
            : redirect()->back()->with('error', "Không thể xóa lĩnh vực {$field->name} vì vẫn còn ngành học thuộc lĩnh vực này.");
    }

    public function storeMajor(Request $request)
    {
        $request->validate(['name' => 'required|string|max:255', 'field_id' => 'required|exists:fields,id']);
        Major::create(['name' => $request->name, 'field_id' => $request->field_id]);

        return redirect()->back()->with('success', 'Đã thêm Ngành học!');
    }

    /** Chỉ xóa ngành chưa được dùng; lý do và cách khóa dòng giống destroyField(). */
    public function destroyMajor(Major $major)
    {
        $deleted = DB::transaction(function () use ($major) {
            Major::whereKey($major->id)->lockForUpdate()->first();
            if ($major->isInUse()) {
                return false;
            }

            $major->delete();

            return true;
        });

        return $deleted
            ? redirect()->back()->with('success', 'Đã xóa Ngành học.')
            : redirect()->back()->with('error', "Không thể xóa ngành {$major->name} vì đang được sinh viên, tin tuyển dụng hoặc trường đào tạo sử dụng.");
    }
}
