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

        <section aria-labelledby="github-projects" class="mt-12 border-t border-rule pt-10">
            <h2 id="github-projects" class="text-3xl font-bold tracking-tight">More on GitHub</h2>
            @php
                $repositories = [
                    'Bitm-3rd-sem-WEB-1-LAB-WORK' => ['BITM Web Technology I', 'HTML exercises for third-semester students, from the structure of a page to building tables.'],
                    'basic-website-demo' => ['MUSAR watch showcase', 'A responsive product page that takes visitors through the watch design and three models in the collection.'],
                    'My-portfoli-by-hand' => ['Hand-built portfolio', 'An HTML portfolio with a developer introduction and a grid of project previews.'],
                ];
            @endphp
            <div class="mt-6 grid gap-5 md:grid-cols-3">
                @foreach ($repositories as $repo => [$title, $description])
                    <article class="flex flex-col gap-3 rounded-3xl border border-rule bg-card p-6">
                        <x-icon name="github" class="size-6 text-accent" />
                        <h3 class="text-xl font-bold tracking-tight">{{ $title }}</h3>
                        <p class="grow leading-relaxed text-muted">{{ $description }}</p>
                        <a href="{{ config('portfolio.social.GitHub') }}/{{ $repo }}" target="_blank" rel="noopener noreferrer" class="print-link">
                            View source<span class="sr-only"> for {{ $title }}</span> <x-icon name="external" class="size-4" />
                        </a>
                    </article>
                @endforeach
            </div>
        </section>

        <div id="roadmap" tabindex="-1" class="mt-12 scroll-mt-6 rounded-[1.4rem] border border-rule bg-card px-6 py-7 outline-none sm:px-8 sm:py-8">
            {{-- Planned projects. Edit or duplicate the list items below. --}}
            <h2 class="text-2xl font-bold tracking-tight">Project roadmap</h2>
            <ul class="mt-6 grid gap-7 md:grid-cols-2 md:gap-12">
                <li class="flex items-start gap-4">
                    <span
                        class="hidden size-11 shrink-0 place-items-center rounded-xl bg-wash text-accent sm:grid"><x-icon name="layers" class="size-5" /></span>
                    <div>
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                            <h3 class="text-lg font-bold tracking-tight">Full-stack web app</h3>
                            <span class="rounded-full bg-wash px-2.5 py-1 text-xs font-bold text-accent">Up next</span>
                        </div>
                        <p class="mt-1.5 leading-relaxed text-pretty text-muted">Connect a React interface to a Node.js API, with user accounts and a SQL database.</p>
                    </div>
                </li>
                <li class="flex items-start gap-4">
                    <span
                        class="hidden size-11 shrink-0 place-items-center rounded-xl bg-wash text-accent sm:grid"><x-icon name="braces" class="size-5" /></span>
                    <div>
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                            <h3 class="text-lg font-bold tracking-tight">API utility</h3>
                            <span class="rounded-full bg-wash px-2.5 py-1 text-xs font-bold text-accent">Planned</span>
                        </div>
                        <p class="mt-1.5 leading-relaxed text-pretty text-muted">Turn data from an external API into a dashboard with useful loading, empty and error states.</p>
                    </div>
                </li>
            </ul>
        </div>
    </section>
</x-layout>
