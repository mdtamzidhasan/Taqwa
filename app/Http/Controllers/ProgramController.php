<?php

namespace App\Http\Controllers;

use App\Enums\ContentStatus;
use App\Models\Program;
use App\Models\ProgramCategory;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProgramController extends Controller
{
    public function index(Request $request): View
    {
        $categories = ProgramCategory::orderBy('sort_order')->get();

        $programs = Program::query()
            ->published()
            ->with('programCategory')
            ->when($request->filled('category'), function ($query) use ($request) {
                $query->whereHas('programCategory', fn ($q) => $q->where('slug', $request->string('category')));
            })
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString();

        return view('public.programs.index', [
            'programs' => $programs,
            'categories' => $categories,
            'activeCategory' => $request->string('category')->toString(),
        ]);
    }

    public function show(Program $program): View
    {
        abort_unless($program->status === ContentStatus::Published, 404);

        $related = Program::query()
            ->published()
            ->where('id', '!=', $program->id)
            ->when($program->program_category_id, fn ($query) => $query->where('program_category_id', $program->program_category_id))
            ->take(3)
            ->get();

        return view('public.programs.show', [
            'program' => $program,
            'related' => $related,
        ]);
    }
}
