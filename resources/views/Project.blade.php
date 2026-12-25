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

        {{-- Each project has its own article. Use a named route for links on this site. --}}
        <article class="mt-8 grid items-center gap-7 md:grid-cols-[1.2fr_1fr] md:gap-[6%]">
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
                    <p class="mt-3 text-sm font-semibold text-muted">The booking app is offline. I’m taking print requests by email.</p>
                @endif
                <ul aria-label="Lab print technologies" class="mt-5 flex flex-wrap gap-2">
                    @foreach (['Laravel', 'Blade', 'SQLite'] as $tool)
                        <li class="rounded-lg border border-rule bg-card px-3 py-1.5 text-sm font-semibold">{{ $tool }}</li>
                    @endforeach
                </ul>
                <a href="{{ route('lab-prints.create') }}" class="print-action mt-6">
                    {{ config('portfolio.static') ? 'Request a print' : 'Book a print' }} <x-icon name="forward" class="size-5" />
                </a>
            </div>
        </article>

        <article id="portfolio" class="mt-12 grid items-center gap-7 border-t border-rule pt-12 md:grid-cols-[1.2fr_1fr] md:gap-[6%]">
            {{-- This screenshot records the original one-page design. --}}
            <figure class="rounded-3xl border border-rule bg-[#e5edff] p-[6%] dark:bg-[#202d4e]">
                <div class="overflow-hidden rounded-lg bg-white shadow-[0_16px_32px_-12px_#13265355]">
                    <div class="flex items-center gap-[1%] border-b border-black/5 bg-[#f9fafc] px-[2%] py-[1.6%]" aria-hidden="true">
                        <span class="aspect-square w-[1.6%] rounded-full bg-[#ff776a]"></span>
                        <span class="aspect-square w-[1.6%] rounded-full bg-[#ffc94d]"></span>
                        <span class="aspect-square w-[1.6%] rounded-full bg-[#5ed295]"></span>
                    </div>
                    <img src="{{ Vite::asset('resources/assets/images/project.webp') }}" alt="Early Aayushman.dev homepage with a Himalayan postcard beside the introduction"
                        width="640" height="380" loading="lazy" class="w-full">
                </div>
                <figcaption class="mt-4 text-center text-sm font-semibold text-muted">My first homepage design</figcaption>
            </figure>

            <div>
                <p class="flex flex-wrap items-center gap-2.5 text-sm font-semibold text-muted">Personal portfolio
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/10 px-2.5 py-1 text-xs font-bold text-emerald-800 dark:text-emerald-300">
                        <x-icon name="check" class="size-3.5" /> Completed
                    </span>
                </p>
                <h2 class="mt-2 text-[clamp(1.8rem,3.3vw,2.75rem)] leading-tight font-bold tracking-[-.055em]">Aayushman.dev</h2>
                <p class="mt-3 leading-relaxed text-pretty text-muted lg:text-lg">I turned my one-page HTML portfolio into a Laravel site. Each page has its own address, and a shared Blade layout keeps the navigation and footer consistent.</p>
                <ul aria-label="Built with" class="mt-5 flex flex-wrap gap-2">
                    <li class="rounded-lg border border-rule bg-card px-3 py-1.5 text-sm font-semibold">Laravel Blade</li>
                    <li class="rounded-lg border border-rule bg-card px-3 py-1.5 text-sm font-semibold">Tailwind CSS</li>
                    <li class="rounded-lg border border-rule bg-card px-3 py-1.5 text-sm font-semibold">JavaScript</li>
                </ul>
                <div class="mt-6 flex flex-wrap items-center gap-x-6 gap-y-2 font-bold">
                    {{-- If scripting is disabled the very same study is an inline disclosure. --}}
                    <button type="button" data-case-open aria-haspopup="dialog" aria-controls="case-portfolio"
                        class="hidden min-h-11 cursor-pointer items-center gap-2 rounded-full bg-ink px-5 text-sm text-paper
                            transition hover:bg-button hover:text-white js:inline-flex">
                        Read case study <x-icon name="external" class="size-[1.1rem]" />
                    </button>
                    <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm text-accent underline-offset-4 hover:underline">
                        View homepage <x-icon name="forward" class="size-4" />
                    </a>
                </div>

                <details data-case-content class="mt-3 js:hidden">
                    <summary class="cursor-pointer py-2 font-bold text-accent">Read case study</summary>
                    <div class="space-y-6 py-3 leading-relaxed text-muted">
                        <div>
                            <h3 class="mb-1 text-lg font-bold text-ink">The problem</h3>
                            <p>My original portfolio loaded its project list in the browser. When scripts failed, the most important part of the page was empty. Planned projects also looked a lot like finished work.</p>
                        </div>
                        <div>
                            <h3 class="mb-1 text-lg font-bold text-ink">The solution</h3>
                            <p>Laravel renders each project in Blade, so the HTML already contains the case study when it reaches the browser. I moved future ideas into a separate roadmap.</p>
                        </div>
                        <div>
                            <h3 class="mb-1 text-lg font-bold text-ink">Key features</h3>
                            <ul class="list-disc space-y-1 pl-5 marker:text-accent">
                                <li>Locally hosted fonts and WebP artwork</li>
                                <li>A keyboard-friendly menu and case study</li>
                                <li>A saved theme that starts with the system preference</li>
                            </ul>
                        </div>
                        <div>
                            <h3 class="mb-1 text-lg font-bold text-ink">A technical challenge</h3>
                            <p>I wanted the case study to work with a keyboard even when JavaScript fails. Blade renders it as expandable text. When the browser supports dialogs, JavaScript moves the same text into a window you can close with Escape.</p>
                        </div>
                        <div>
                            <h3 class="mb-1 text-lg font-bold text-ink">What I learned</h3>
                            <p>Testing the page with scripts disabled caught gaps that a normal desktop preview missed. I now put the content and navigation in the HTML first and add interactions on top.</p>
                        </div>
                    </div>
                </details>
                {{-- Native modal provides focus containment and Escape. JS moves the
                          content from the disclosure into this shell, without duplicating it. --}}
                <dialog id="case-portfolio" aria-labelledby="portfolio-title"
                    class="fixed inset-0 m-auto max-h-[85svh] w-[min(90%,40rem)] overflow-auto overscroll-contain rounded-3xl
                        bg-card text-ink shadow-2xl backdrop:bg-[#08132d]/60 backdrop:backdrop-blur-sm">
                    <div class="sticky top-0 flex items-center justify-between gap-3 border-b border-rule bg-card px-6 py-4 sm:px-8">
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-accent">Case study</p>
                            <h3 id="portfolio-title" class="text-xl font-bold tracking-tight wrap-anywhere sm:text-2xl">Aayushman.dev</h3>
                        </div>
                        <button type="button" data-case-close autofocus aria-label="Close case study"
                            class="grid size-11 shrink-0 cursor-pointer place-items-center rounded-full bg-wash transition-colors
                                hover:text-accent"><x-icon name="close" class="size-5" /></button>
                    </div>
                    <div data-case-body class="px-6 pt-3 pb-6 sm:px-8"></div>
                </dialog>
            </div>
        </article>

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
