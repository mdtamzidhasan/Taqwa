<?php

namespace App\Http\Controllers;

use App\Enums\PageStatus;
use App\Models\Page;

class InformationController extends Controller
{
    public function __invoke(string $slug)
    {
        abort_unless(in_array($slug, ['privacy', 'terms', 'refunds'], true), 404);
        $page = Page::where('slug', $slug)->where('status', PageStatus::Published)->firstOrFail();

        return view('public.about', ['page' => $page]);
    }
}
