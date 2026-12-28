<x-layout>
    <section id="projects" aria-labelledby="projects-title" class="site-container py-12 md:py-16">
        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
            <h1 id="projects-title" class="text-section leading-tight font-bold tracking-[-.065em]">Projects<span class="text-accent">.</span></h1>
            <a href="{{ config('portfolio.social.GitHub') }}?tab=repositories" target="_blank" rel="noopener noreferrer"
                class="inline-flex min-h-11 items-center gap-2 text-sm font-bold tracking-tight hover:text-accent sm:text-base">
                <x-icon name="github" class="size-5" />
                View GitHub <x-icon name="external" class="size-4" />
            </a>
        </div>

        <div class="mt-8">
            <x-portfolio-project />
        </div>

        {{-- Each project has its own article. Use a named route for links on this site. --}}
        <article class="mt-12 grid items-center gap-7 border-t border-rule pt-12 md:grid-cols-[1.2fr_1fr] md:gap-[6%]">
            <div class="relative grid place-items-center overflow-hidden rounded-3xl border border-rule bg-wash p-[6%]">
                <span aria-hidden="true" class="dot-paper absolute inset-0"></span>
                <x-print-illustration class="relative w-full max-w-[25rem]" />
            </div>
            <div>
                <p class="w-fit -rotate-2 font-pen text-[1.75rem] leading-none font-bold text-accent">Built for my class</p>
                <h2 class="mt-3 text-[clamp(1.8rem,3.3vw,2.75rem)] leading-tight font-bold tracking-[-.055em]">Lab print booking</h2>
                <p class="mt-3 leading-relaxed text-pretty text-muted lg:text-lg">I needed a way to track which lab reports my classmates wanted and how many copies to print. I built a Laravel app that issues a ticket for {{ config('lab_prints.discount_percent') }}% off at pickup.</p>
                <p class="mt-3 leading-relaxed text-pretty text-muted">The private dashboard lets me mark orders ready, validate each ticket and apply the discount once.</p>
                @if (config('portfolio.static'))
                    <p class="mt-3 text-sm font-semibold text-muted">Save your ticket as an image and show it to me in class.</p>
                @endif
                <ul aria-label="Lab print technologies" class="mt-5 flex flex-wrap gap-2">
                    @foreach (['Laravel', 'Blade', 'SQLite', 'Cloudflare Workers', 'D1'] as $tool)
                        <li class="rounded-lg border border-rule bg-card px-3 py-1.5 text-sm font-semibold">{{ $tool }}</li>
                    @endforeach
                </ul>
                <a href="{{ route('lab-prints.create') }}" class="print-action mt-6">
                    {{ config('portfolio.static') ? 'Create a ticket' : 'Book a print' }} <x-icon name="forward" class="size-5" />
                </a>
            </div>
        </article>

        <section aria-labelledby="github-title" class="mt-14 border-t border-rule pt-10">
            <div class="flex items-center gap-3">
                <x-icon name="github" class="size-7" />
                <h2 id="github-title" class="text-3xl font-bold tracking-tight">More work on GitHub</h2>
            </div>
            <div class="mt-7 grid gap-5 md:grid-cols-3">
                @foreach (config('portfolio.projects') as $project)
                    <article class="group flex min-w-0 flex-col rounded-3xl border border-rule bg-card p-6 transition-colors hover:border-accent">
                        <div class="flex items-center justify-between">
                            <span class="grid size-12 place-items-center rounded-2xl bg-wash text-accent">
                                <x-icon :name="$project['icon']" class="size-6" />
                            </span>
                            <p class="text-xs font-bold text-muted">{{ $project['tools'] }}</p>
                        </div>
                        <h3 class="mt-6 text-xl font-bold leading-tight tracking-tight">{{ $project['name'] }}</h3>
                        <p class="mt-3 grow text-pretty leading-relaxed text-muted">{{ $project['description'] }}</p>
                        <a class="print-link mt-5 w-fit" href="{{ config('portfolio.social.GitHub').'/'.$project['repository'] }}"
                            target="_blank" rel="noopener noreferrer" aria-label="View {{ $project['name'] }} on GitHub">
                            View source <x-icon name="external" class="size-4" />
                        </a>
                    </article>
                @endforeach
            </div>
        </section>
    </section>
</x-layout>
