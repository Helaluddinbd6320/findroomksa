<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLeadRequest;
use App\Models\Area;
use App\Models\Country;
use App\Services\MatchingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Contracts\View\View;

class RoomRequestController extends Controller
{
    public function create(): View
    {
        return view('public.requests.create', [
            // Whitelisted columns only.
            'areas' => Area::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'countries' => Country::where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(StoreLeadRequest $request, MatchingService $matching): RedirectResponse
    {
        $matching->intake($request->validated(), $request->input('src'));

        return redirect()->route('requests.thanks');
    }

    public function thanks(): View
    {
        return view('public.requests.thanks');
    }
}