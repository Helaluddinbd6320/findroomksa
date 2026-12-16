<?php

namespace App\View\Components;

use App\Models\Area;
use App\Models\Country;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

class SearchForm extends Component
{
    public Collection $areas;

    public Collection $countries;

    /**
     * @param  string  $idp   keeps element ids unique when the form appears more than once on a page
     * @param  bool  $wide    two-column layout on desktop (home hero)
     */
    public function __construct(public string $idp = 'sf', public bool $wide = false)
    {
        $this->areas = Area::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'slug', 'aliases']);
        $this->countries = Country::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);
    }

    public function render(): View
    {
        return view('components.search-form');
    }
}