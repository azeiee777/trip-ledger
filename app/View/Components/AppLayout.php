<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class AppLayout extends Component
{
    /**
     * @param  array<string, string>  $breadcrumbs  Parent pages as label => URL; the title is the last crumb.
     */
    public function __construct(
        public string $title,
        public array $breadcrumbs = [],
    ) {}

    public function render(): View
    {
        return view('layouts.app');
    }
}
