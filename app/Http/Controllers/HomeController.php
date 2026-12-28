<?php

namespace App\Http\Controllers;

use App\Contracts\BotProtector;
use App\Models\DonationCategory;
use App\Models\ImpactStatistic;
use App\Models\NewsPost;
use App\Models\Program;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(BotProtector $botProtector): View
    {
        $featuredCategories = DonationCategory::query()->active()->featured()->orderBy('sort_order')->take(3)->get();

        if ($featuredCategories->isEmpty()) {
            $featuredCategories = DonationCategory::query()->active()->orderBy('sort_order')->take(3)->get();
        }

        $featuredPrograms = Program::query()->published()->with('programCategory')->latest('published_at')->take(3)->get();
        $recentNews = NewsPost::query()->published()->latest('published_at')->take(3)->get();
        $impactStatistics = ImpactStatistic::query()->where('is_active', true)->orderBy('sort_order')->get();

        return view('public.home', [
            'featuredCategories' => $featuredCategories,
            'featuredPrograms' => $featuredPrograms,
            'recentNews' => $recentNews,
            'impactStatistics' => $impactStatistics,
            'honeypotField' => $botProtector->honeypotFieldName(),
            'renderedAtToken' => method_exists($botProtector, 'renderedAtToken')
                ? $botProtector->renderedAtToken()
                : null,
            'timestampField' => method_exists($botProtector, 'timestampFieldName')
                ? $botProtector->timestampFieldName()
                : 'form_rendered_at',
        ]);
    }
}
