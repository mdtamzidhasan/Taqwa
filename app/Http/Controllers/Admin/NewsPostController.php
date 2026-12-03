<?php

namespace App\Http\Controllers\Admin;

use App\Actions\News\ApproveNewsPost;
use App\Actions\News\ArchiveNewsPost;
use App\Actions\News\CreateNewsPost;
use App\Actions\News\PublishNewsPost;
use App\Actions\News\RejectNewsPost;
use App\Actions\News\SubmitNewsPost;
use App\Actions\News\UpdateNewsPost;
use App\Enums\MediaType;
use App\Exceptions\NewsPostTransitionConflict;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\News\ApproveNewsPostRequest;
use App\Http\Requests\Admin\News\ArchiveNewsPostRequest;
use App\Http\Requests\Admin\News\IndexNewsPostsRequest;
use App\Http\Requests\Admin\News\PublishNewsPostRequest;
use App\Http\Requests\Admin\News\RejectNewsPostRequest;
use App\Http\Requests\Admin\News\StoreNewsPostRequest;
use App\Http\Requests\Admin\News\SubmitNewsPostRequest;
use App\Http\Requests\Admin\News\UpdateNewsPostRequest;
use App\Models\AuditLog;
use App\Models\MediaFile;
use App\Models\NewsCategory;
use App\Models\NewsPost;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;

class NewsPostController extends Controller
{
    public function index(IndexNewsPostsRequest $request): View
    {
        $newsPosts = NewsPost::query()
            ->with(['newsCategory', 'createdBy'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('author'), fn ($query) => $query->where('created_by', $request->integer('author')))
            ->when($request->filled('from'), fn ($query) => $query->whereDate('created_at', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('created_at', '<=', $request->date('to')))
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search');

                $query->where(function ($query) use ($search) {
                    $query->where('title_en', 'like', "%{$search}%")
                        ->orWhere('title_bn', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%");
                });
            })
            ->latest('updated_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.news.index', [
            'newsPosts' => $newsPosts,
            'authors' => User::query()
                ->whereIn('id', NewsPost::query()->distinct()->pluck('created_by'))
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', NewsPost::class);

        return view('admin.news.create', [
            'categories' => NewsCategory::orderBy('sort_order')->get(),
        ]);
    }

    public function store(StoreNewsPostRequest $request, CreateNewsPost $action): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('featured_image')) {
            $data['featured_image'] = $request->file('featured_image')->store('news/featured', 'public');
        }

        $newsPost = $action->handle($data, $request->user());

        $this->storeGalleryUploads($newsPost, $request->file('gallery', []), $request->user());

        return redirect()
            ->route('admin.news.show', $newsPost)
            ->with('status', __('Story created as a draft.'));
    }

    public function show(NewsPost $newsPost): View
    {
        Gate::authorize('view', $newsPost);

        $newsPost->load([
            'newsCategory', 'createdBy', 'submittedBy', 'reviewedBy', 'publishedBy',
            'reviewLogs' => fn ($query) => $query->with('reviewedBy')->latest(),
            'galleryImages',
        ]);

        $auditLogs = AuditLog::query()
            ->where('auditable_type', NewsPost::class)
            ->where('auditable_id', $newsPost->id)
            ->with('user')
            ->latest()
            ->get();

        return view('admin.news.show', [
            'newsPost' => $newsPost,
            'auditLogs' => $auditLogs,
        ]);
    }

    public function edit(NewsPost $newsPost): View
    {
        Gate::authorize('update', $newsPost);

        return view('admin.news.edit', [
            'newsPost' => $newsPost->load('galleryImages'),
            'categories' => NewsCategory::orderBy('sort_order')->get(),
        ]);
    }

    public function update(UpdateNewsPostRequest $request, NewsPost $newsPost, UpdateNewsPost $action): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('featured_image')) {
            $data['featured_image'] = $request->file('featured_image')->store('news/featured', 'public');
        }

        $action->handle($newsPost, $data, $request->user());

        $this->storeGalleryUploads($newsPost, $request->file('gallery', []), $request->user());

        return redirect()
            ->route('admin.news.show', $newsPost)
            ->with('status', __('Story updated.'));
    }

    public function preview(NewsPost $newsPost): View
    {
        Gate::authorize('view', $newsPost);

        $newsPost->load('galleryImages', 'newsCategory');

        return view('public.news.show', [
            'newsPost' => $newsPost,
            'related' => collect(),
            'isPreview' => true,
        ]);
    }

    public function submit(SubmitNewsPostRequest $request, NewsPost $newsPost, SubmitNewsPost $action): RedirectResponse
    {
        try {
            $action->handle($newsPost, $request->user());
        } catch (NewsPostTransitionConflict $exception) {
            return back()->withErrors(['news_post' => $exception->getMessage()]);
        }

        return redirect()->route('admin.news.show', $newsPost)->with('status', __('Story submitted for review.'));
    }

    public function approve(ApproveNewsPostRequest $request, NewsPost $newsPost, ApproveNewsPost $action): RedirectResponse
    {
        try {
            $action->handle($newsPost, $request->user());
        } catch (NewsPostTransitionConflict $exception) {
            return back()->withErrors(['news_post' => $exception->getMessage()]);
        }

        return redirect()->route('admin.news.show', $newsPost)->with('status', __('Story approved and published.'));
    }

    public function reject(RejectNewsPostRequest $request, NewsPost $newsPost, RejectNewsPost $action): RedirectResponse
    {
        try {
            $action->handle($newsPost, $request->user(), $request->string('rejection_reason'));
        } catch (NewsPostTransitionConflict $exception) {
            return back()->withErrors(['news_post' => $exception->getMessage()]);
        }

        return redirect()->route('admin.news.show', $newsPost)->with('status', __('Story rejected.'));
    }

    public function publish(PublishNewsPostRequest $request, NewsPost $newsPost, PublishNewsPost $action): RedirectResponse
    {
        try {
            $action->handle($newsPost, $request->user());
        } catch (NewsPostTransitionConflict $exception) {
            return back()->withErrors(['news_post' => $exception->getMessage()]);
        }

        return redirect()->route('admin.news.show', $newsPost)->with('status', __('Story published.'));
    }

    public function archive(ArchiveNewsPostRequest $request, NewsPost $newsPost, ArchiveNewsPost $action): RedirectResponse
    {
        try {
            $action->handle($newsPost, $request->user());
        } catch (NewsPostTransitionConflict $exception) {
            return back()->withErrors(['news_post' => $exception->getMessage()]);
        }

        return redirect()->route('admin.news.show', $newsPost)->with('status', __('Story archived.'));
    }

    /**
     * @param  UploadedFile[]  $files
     */
    protected function storeGalleryUploads(NewsPost $newsPost, array $files, User $uploader): void
    {
        foreach ($files as $file) {
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                continue;
            }

            $path = $file->store('news/gallery', 'public');

            MediaFile::create([
                'mediable_type' => NewsPost::class,
                'mediable_id' => $newsPost->id,
                'disk' => 'public',
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
                'type' => MediaType::Image,
                'uploaded_by' => $uploader->id,
            ]);
        }
    }
}
