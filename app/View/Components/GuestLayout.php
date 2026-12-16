<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class GuestLayout extends Component
{
    public function __construct(
        public string $title,
        public ?string $heading = null,
        public ?string $description = null,
        public bool $aside = true,
    ) {}

    public function render(): View
    {
        return view('layouts.guest');
    }
}
