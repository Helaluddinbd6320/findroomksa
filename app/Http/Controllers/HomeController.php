<?php

namespace App\Http\Controllers;

use App\Queries\PublicListingQuery;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $featured = PublicListingQuery::available()->promotedNow()->inRandomOrder()->limit(3)->get();

        $latest = PublicListingQuery::available()
            ->when($featured->isNotEmpty(), fn ($q) => $q->whereNotIn('listings.id', $featured->pluck('id')))
            ->orderByDesc('listings.created_at')
            ->limit(config('site.home_latest'))
            ->get();

        return view('home', compact('featured', 'latest'));
    }
}