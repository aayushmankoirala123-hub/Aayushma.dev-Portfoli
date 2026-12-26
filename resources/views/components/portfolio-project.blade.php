@props(['home' => false])

<article id="portfolio" class="grid items-center gap-7 md:grid-cols-[1.2fr_1fr] md:gap-[6%]">
    {{-- This screenshot records the original one-page design. --}}
    <figure class="rounded-3xl border border-rule bg-[#e5edff] p-[6%] dark:bg-[#202d4e]">
        <div class="overflow-hidden rounded-lg bg-white shadow-[0_16px_32px_-12px_#13265355]">
            <div class="flex items-center gap-[1%] border-b border-black/5 bg-[#f9fafc] px-[2%] py-[1.6%]" aria-hidden="true">
                <span class="aspect-square w-[1.6%] rounded-full bg-[#ff776a]"></span>
                <span class="aspect-square w-[1.6%] rounded-full bg-[#ffc94d]"></span>
                <span class="aspect-square w-[1.6%] rounded-full bg-[#5ed295]"></span>
            </div>
            <img src="{{ Vite::asset('resources/assets/images/project.webp') }}" alt="Early Aayushman.dev homepage with a Himalayan postcard beside the introduction"
                width="640" height="380" loading="{{ $home ? 'lazy' : 'eager' }}" decoding="async" class="w-full">
        </div>
        <figcaption class="mt-4 text-center text-sm font-semibold text-muted">My first homepage design</figcaption>
    </figure>

    <div>
        <p class="flex flex-wrap items-center gap-2.5 text-sm font-semibold text-muted">Personal portfolio
            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/10 px-2.5 py-1 text-xs font-bold text-emerald-800 dark:text-emerald-300">
                <x-icon name="check" class="size-3.5" /> Completed
            </span>
        </p>
        @if ($home)
            <h3 class="mt-2 text-[clamp(1.8rem,3.3vw,2.75rem)] leading-tight font-bold tracking-[-.055em]">Aayushman.dev</h3>
        @else
            <h2 class="mt-2 text-[clamp(1.8rem,3.3vw,2.75rem)] leading-tight font-bold tracking-[-.055em]">Aayushman.dev</h2>
        @endif
        <p class="mt-3 leading-relaxed text-pretty text-muted lg:text-lg">This site started as a single HTML file. I rebuilt it in Laravel so I can update a section once and show it on both the homepage and its own page.</p>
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
            @if ($home)
                <a href="{{ config('portfolio.repository') }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm text-accent underline-offset-4 hover:underline"
                    target="_blank" rel="noopener noreferrer">
                    <x-icon name="github" class="size-4" /> Source code <x-icon name="external" class="size-4" />
                </a>
            @else
                <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm text-accent underline-offset-4 hover:underline">
                    View homepage <x-icon name="forward" class="size-4" />
                </a>
            @endif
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
                    <p>Laravel renders each project in Blade, so the HTML already contains the case study when it reaches the browser. A publish command turns the same views into static pages for GitHub Pages.</p>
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
