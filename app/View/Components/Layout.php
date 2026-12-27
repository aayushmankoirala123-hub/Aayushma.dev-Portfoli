<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Layout extends Component
{
    public function __construct(public ?bool $onlinePrints = null) {}

    public function render(): View
    {
        return view('components.layout');
    }
}
