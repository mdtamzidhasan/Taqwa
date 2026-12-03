<?php

namespace App\Http\Controllers;

use App\Models\NewsPost;
use App\Models\Program;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $staticRoutes = [
            ['route' => route('home'), 'priority' => '1.0'],
            ['route' => route('programs.index'), 'priority' => '0.8'],
            ['route' => route('about'), 'priority' => '0.6'],
            ['route' => route('news.index'), 'priority' => '0.7'],
            ['route' => route('contact'), 'priority' => '0.5'],
            ['route' => route('donations.create'), 'priority' => '0.9'],
            ['route' => route('membership.create'), 'priority' => '0.7'],
        ];

        $programs = Program::query()->published()->get()->map(fn (Program $program) => [
            'route' => route('programs.show', $program),
            'lastmod' => $program->updated_at,
            'priority' => '0.7',
        ]);

        $newsPosts = NewsPost::query()->published()->get()->map(fn (NewsPost $newsPost) => [
            'route' => route('news.show', $newsPost),
            'lastmod' => $newsPost->updated_at,
            'priority' => '0.6',
        ]);

        $urls = collect($staticRoutes)->merge($programs)->merge($newsPosts);

        return response()
            ->view('sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml');
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /dashboard',
            'Disallow: /profile',
            '',
            'Sitemap: '.route('sitemap'),
        ];

        return response(implode("\n", $lines), 200)->header('Content-Type', 'text/plain');
    }
}
