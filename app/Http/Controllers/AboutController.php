<?php

namespace App\Http\Controllers;

use App\Enums\PageStatus;
use App\Models\Page;
use Illuminate\View\View;

class AboutController extends Controller
{
    public function __invoke(): View
    {
        $page = Page::query()
            ->where('slug', 'about')
            ->where('status', PageStatus::Published)
            ->first();

        return view('public.about', [
            'page' => $page,
        ]);
    }
}
