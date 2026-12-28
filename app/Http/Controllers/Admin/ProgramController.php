<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Programs\SaveProgramRequest;
use App\Models\Program;
use App\Models\ProgramCategory;
use App\Services\Audit\AuditLogger;
use App\Services\ProgramSupportFund;
use App\Support\UniqueSlugGenerator;
use App\Support\YouTubeVideo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProgramController extends Controller
{
    public function index()
    {
        Gate::authorize('program.view');

        return view('admin.programs.index', ['programs' => Program::with('programCategory')->latest('id')->paginate(20)]);
    }

    public function create()
    {
        Gate::authorize('program.create');

        return view('admin.programs.form', ['program' => new Program, 'categories' => ProgramCategory::orderBy('sort_order')->orderBy('name_en')->get()]);
    }

    public function store(SaveProgramRequest $request)
    {
        $program = $this->persist($request);

        return redirect()->route('admin.programs.edit', $program)->with('status', __('programs.saved'));
    }

    public function edit(Program $program)
    {
        Gate::authorize('program.update');

        return view('admin.programs.form', ['program' => $program, 'categories' => ProgramCategory::orderBy('sort_order')->orderBy('name_en')->get()]);
    }

    public function update(SaveProgramRequest $request, Program $program)
    {
        $this->persist($request, $program);

        return redirect()->route('admin.programs.edit', $program)->with('status', __('programs.saved'));
    }

    public function archive(Request $request, Program $program)
    {
        Gate::authorize('program.archive');
        $program->update(['status' => ContentStatus::Archived]);
        AuditLogger::log('program.archived', $program, $request->user()->id);

        return redirect()->route('admin.programs.index')->with('status', __('programs.archived'));
    }

    private function attributes(SaveProgramRequest $request): array
    {
        $data = $request->safe()->except(['featured_image']);
        $videoId = YouTubeVideo::id($data['youtube_url'] ?? null);
        $data['youtube_url'] = $videoId ? 'https://www.youtube.com/watch?v='.$videoId : null;
        $data['excerpt_en'] = Str::limit(strip_tags($data['body_en']), 220);
        $data['excerpt_bn'] = Str::limit(strip_tags($data['body_bn']), 220);
        $publishedAt = $request->route('program')?->published_at;
        $data['published_at'] = $data['status'] === 'published' ? ($publishedAt && $publishedAt->lte(now()) ? $publishedAt : now()) : null;
        $data['published_by'] = $data['status'] === 'published' ? $request->user()->id : null;

        return $data;
    }

    private function persist(SaveProgramRequest $request, ?Program $program = null): Program
    {
        $imagePath = null;
        if ($request->hasFile('featured_image')) {
            $imagePath = $request->file('featured_image')->store('programs/featured', 'public');
            if (! $imagePath) {
                throw ValidationException::withMessages(['featured_image' => __('programs.image_upload_failed')]);
            }
        }

        try {
            return DB::transaction(function () use ($request, $program, $imagePath) {
                $data = $this->attributes($request);
                if ($imagePath) {
                    $data['featured_image'] = $imagePath;
                }
                $isNew = $program === null;
                if ($isNew) {
                    $program = Program::create($data + [
                        'slug' => UniqueSlugGenerator::generate(Program::class, Str::limit(Str::slug($data['title_en']), 200, '')),
                        'created_by' => $request->user()->id,
                        'donation_category_id' => ProgramSupportFund::get()->id,
                    ]);
                } else {
                    $program->fill($data);
                    $program->donation_category_id ??= ProgramSupportFund::get()->id;
                    $program->save();
                }
                AuditLogger::log($isNew ? 'program.created' : 'program.updated', $program, $request->user()->id, [], ['status' => $program->status->value]);

                return $program;
            });
        } catch (Throwable $exception) {
            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }
            throw $exception;
        }
    }
}
