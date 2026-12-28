<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class AppLayout extends Component
{
    /**
     * @param  list<array{0: string, 1?: string|null}>  $breadcrumbs  Label and URL per step; the last one is the current page.
     */
    public function __construct(
        public ?string $title = null,
        public array $breadcrumbs = [],
    ) {
        $this->breadcrumbs = array_map(fn (array $item) => [$item[0], $item[1] ?? null], $breadcrumbs);
    }

    /**
     * Get the view / contents that represents the component.
     */
    public function render(): View
    {
        return view('layouts.app');
    }
}
