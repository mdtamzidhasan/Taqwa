<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProgramCategory;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProgramCategoryController extends Controller
{
    public function index()
    {
        Gate::authorize('category.manage');

        return view('admin.programs.categories', ['categories' => ProgramCategory::withCount('programs')->orderBy('sort_order')->orderBy('name_en')->paginate(20)]);
    }

    public function store(Request $request)
    {
        Gate::authorize('category.manage');
        $data = $this->validateCategory($request);
        $category = ProgramCategory::create($data + ['slug' => (Str::limit(Str::slug($data['name_en']), 200, '') ?: 'category').'-'.Str::lower(Str::random(8))]);
        AuditLogger::log('program_category.created', $category, $request->user()->id);

        return back()->with('status', __('programs.category_saved'));
    }

    public function update(Request $request, ProgramCategory $programCategory)
    {
        Gate::authorize('category.manage');
        $programCategory->update($this->validateCategory($request));
        AuditLogger::log('program_category.updated', $programCategory, $request->user()->id);

        return back()->with('status', __('programs.category_saved'));
    }

    public function destroy(Request $request, ProgramCategory $programCategory)
    {
        Gate::authorize('category.manage');
        if ($programCategory->programs()->withTrashed()->exists()) {
            throw ValidationException::withMessages(['category' => __('programs.category_in_use')]);
        }
        AuditLogger::log('program_category.deleted', $programCategory, $request->user()->id);
        $programCategory->delete();

        return back()->with('status', __('programs.category_deleted'));
    }

    private function validateCategory(Request $request): array
    {
        return $request->validate([
            'name_en' => ['required', 'string', 'max:180'],
            'name_bn' => ['required', 'string', 'max:180'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:100000'],
        ]);
    }
}
