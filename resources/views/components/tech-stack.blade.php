{{-- The keys match icon names in icons.blade.php. Add or reorder technologies here. --}}
@php
    $technologies = [
        'html' => 'HTML',
        'css' => 'CSS',
        'javascript' => 'JavaScript',
        'php' => 'PHP',
        'laravel' => 'Laravel',
        'react' => 'React',
        'tailwind' => 'Tailwind CSS',
        'node' => 'Node.js',
        'database' => 'SQL',
        'git' => 'Git',
        'github' => 'GitHub',
    ];
@endphp

<div id="tech-stack" class="site-container grid grid-cols-[1fr_auto] items-center gap-y-2 border-y border-rule
    pt-3 pb-5 md:grid-cols-[auto_minmax(0,1fr)_auto] md:py-6">
    <a href="{{ route('skills') }}" id="stack-label"
        class="flex min-h-11 w-fit items-center gap-2.5 text-xs font-extrabold tracking-[.15em] text-muted
            uppercase hover:text-accent md:mr-6 md:pr-6 md:shadow-[inset_-1px_0_var(--outline)]">
        <span class="size-2 rounded-full bg-accent" aria-hidden="true"></span> Tech stack
    </a>

    <div id="stack-controls" hidden class="flex items-center gap-2 md:order-last md:ml-5">
        <button type="button" data-step="-1" aria-label="Scroll technologies left" aria-controls="stack-scroll"
            class="grid size-11 cursor-pointer place-items-center rounded-full border border-outline bg-card
                transition hover:enabled:border-accent hover:enabled:text-accent disabled:cursor-default disabled:opacity-40">
            <x-icon name="forward" class="size-5 rotate-180" />
        </button>
        <button type="button" data-step="1" aria-label="Scroll technologies right" aria-controls="stack-scroll"
            class="grid size-11 cursor-pointer place-items-center rounded-full border border-outline bg-card
                transition hover:enabled:border-accent hover:enabled:text-accent disabled:cursor-default disabled:opacity-40">
            <x-icon name="forward" class="size-5" />
        </button>
    </div>

    <div id="stack-scroll" role="group" aria-labelledby="stack-label" tabindex="0"
        class="min-w-0 overflow-x-auto overscroll-x-contain rounded-sm max-md:col-span-2">
        <ul class="flex w-max min-w-full items-center justify-between gap-x-6 py-2 text-base font-bold lg:gap-x-8
            tracking-[-.025em] whitespace-nowrap select-none lg:text-[1.05rem]" role="list">
            @foreach ($technologies as $icon => $label)
                <li class="flex items-center gap-2">
                    <x-icon :name="$icon" class="size-7" /> {{ $label }}
                </li>
            @endforeach
        </ul>
    </div>
</div>
