<?php

namespace App\Http\Controllers;

use App\Enums\ContentStatus;
use App\Models\NewsCategory;
use App\Models\NewsPost;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NewsController extends Controller
{
    public function index(Request $request): View
    {
        $categories = NewsCategory::orderBy('sort_order')->get();

        $featuredStories = NewsPost::query()
            ->published()
            ->featured()
            ->latest('published_at')
            ->take(3)
            ->get();

        $newsPosts = NewsPost::query()
            ->published()
            ->with('newsCategory')
            ->when($request->filled('category'), function ($query) use ($request) {
                $query->whereHas('newsCategory', fn ($q) => $q->where('slug', $request->string('category')));
            })
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search');

                $query->where(function ($query) use ($search) {
                    $query->where('title_bn', 'like', "%{$search}%")
                        ->orWhere('title_en', 'like', "%{$search}%")
                        ->orWhere('excerpt_bn', 'like', "%{$search}%")
                        ->orWhere('excerpt_en', 'like', "%{$search}%");
                });
            })
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString();

        return view('public.news.index', [
            'newsPosts' => $newsPosts,
            'categories' => $categories,
            'featuredStories' => $featuredStories,
            'activeCategory' => $request->string('category')->toString(),
            'search' => $request->string('search')->toString(),
        ]);
    }

    public function show(NewsPost $newsPost): View
    {
        abort_unless(
            $newsPost->status === ContentStatus::Published && $newsPost->published_at?->lessThanOrEqualTo(now()),
            404
        );

        $newsPost->load('galleryImages', 'newsCategory');

        $related = NewsPost::query()
            ->published()
            ->where('id', '!=', $newsPost->id)
            ->when($newsPost->news_category_id, fn ($query) => $query->where('news_category_id', $newsPost->news_category_id))
            ->take(3)
            ->get();

        return view('public.news.show', [
            'newsPost' => $newsPost,
            'related' => $related,
        ]);
    }
}
