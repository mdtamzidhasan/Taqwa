<?php

namespace App\Http\Controllers;

use App\Contracts\BotProtector;
use App\Models\Program;
use App\Models\ProgramCategory;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProgramController extends Controller
{
    public function index(Request $request): View
    {
        return view('public.programs.index', [
            'programs' => Program::published()->with('programCategory')
                ->when($request->filled('category'), fn ($query) => $query->whereHas('programCategory', fn ($category) => $category->where('slug', $request->string('category'))))
                ->latest('published_at')->latest('id')->paginate(9)->withQueryString(),
            'categories' => ProgramCategory::orderBy('sort_order')->orderBy('name_en')->get(),
            'activeCategory' => $request->string('category')->toString(),
            'isDashboard' => $request->routeIs('dashboard.programs.*'),
            'donationPrograms' => $request->user() ? $this->donationPrograms() : collect(),
        ]);
    }

    public function show(Program $program, Request $request, BotProtector $botProtector): View
    {
        abort_unless(Program::published()->whereKey($program->id)->exists(), 404);
        $program->load('programCategory', 'donationCategory');

        return view('public.programs.show', [
            'program' => $program,
            'related' => Program::published()->with('programCategory')->whereKeyNot($program->id)
                ->when($program->program_category_id, fn ($query) => $query->where('program_category_id', $program->program_category_id))
                ->latest('published_at')->take(3)->get(),
            'isDashboard' => $request->routeIs('dashboard.programs.*'),
            'donationPrograms' => $this->donationPrograms(),
            'honeypotField' => $botProtector->honeypotFieldName(),
            'renderedAtToken' => method_exists($botProtector, 'renderedAtToken') ? $botProtector->renderedAtToken() : null,
            'timestampField' => method_exists($botProtector, 'timestampFieldName') ? $botProtector->timestampFieldName() : 'form_rendered_at',
        ]);
    }

    private function donationPrograms()
    {
        return Program::published()->acceptingDonations()->orderBy('title_en')->get(['id', 'slug', 'title_en', 'title_bn']);
    }
}
