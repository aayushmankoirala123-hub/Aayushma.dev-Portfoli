{{-- On tablets and larger screens, the intro and portrait appear side by side. --}}
<section id="home" aria-labelledby="name" tabindex="-1" class="overflow-clip outline-none">
    <div class="site-container grid items-center gap-y-12 pt-11 pb-16 md:grid-cols-[54%_46%] md:py-[clamp(3.75rem,5.1vw,5.25rem)]">
        <div class="relative z-10 max-md:mx-auto max-md:text-center">
            <p
                class="relative mb-3 w-fit -rotate-3 font-pen text-[clamp(1.9rem,2.85vw,2.65rem)] leading-none font-bold
                    text-accent max-md:mx-auto">
                Namaste, I’m
                {{-- Three short pen strokes finish the greeting. --}}
                <svg aria-hidden="true" viewBox="0 0 40 40"
                    class="absolute -top-[.18em] -right-[1em] w-[.85em] fill-none stroke-current" stroke-linecap="round" stroke-width="3.7">
                    <path d="M5 18Q8 7 8 4M15 23Q21 14 28 10M21 32Q30 29 37 30"/>
                </svg>
            </p>
            <h1 id="name"
                class="text-[clamp(3rem,15.1vw,5.75rem)] leading-[1.015] font-[780] tracking-[-.068em]
                    md:text-[min(7.45vw,6.38rem)]">
                <span class="block">Aayushman</span>
                <span class="relative inline-block text-accent">Koirala.<svg aria-hidden="true"
                        class="absolute -bottom-[.155em] -left-[.015em] h-[.19em] w-full overflow-visible fill-marker" viewBox="0 0 335 21" preserveAspectRatio="none">
                        <path d="M4 12C78 -2 232 -3 327 9Q334 11 330 15C229 6 95 6 8 20Q-1 20 4 12Z"/>
                        <path d="M40 19Q165 0 312 18Q322 19 314 21Q177 9 40 21Z"/>
                    </svg></span>
            </h1>

            <div class="mt-7 flex flex-wrap items-center gap-x-2 gap-y-2 max-md:justify-center sm:mt-8 sm:gap-x-4 lg:mt-9">
                <p class="text-[clamp(1.32rem,2vw,1.82rem)] leading-tight font-bold tracking-[-.04em]">Full-Stack Developer</p>
                <a href="{{ route('contact') }}"
                    class="inline-flex items-center gap-2 rounded-full border border-emerald-600/20 bg-emerald-500/[.075] px-3
                        py-1.5 text-[.8rem] leading-tight font-semibold text-emerald-800 transition-colors
                        hover:border-emerald-500 dark:text-emerald-300">
                    <span class="size-2 rounded-full bg-emerald-500" aria-hidden="true"></span>
                    Open to work
                </a>
            </div>
            <p
                class="mt-4 max-w-[29em] text-[clamp(1rem,1.35vw,1.17rem)] leading-[1.65] tracking-[-.012em] text-pretty
                    text-muted max-md:mx-auto">
                I’m a BITM student in Nepal. I build web apps with Laravel, JavaScript and SQL, including a print booking system for my classmates.
            </p>

            {{-- Named routes keep these links in sync with routes/web.php. --}}
            <div
                class="mt-7 flex flex-wrap items-center gap-3 max-md:justify-center sm:gap-4 lg:mt-8 max-[360px]:gap-2
                    max-[360px]:[&>a]:gap-1.5 max-[360px]:[&>a]:px-3 md:max-lg:[&>a]:px-4">
                <a href="{{ route('project') }}"
                    class="group inline-flex min-h-12 items-center justify-center gap-2.5 rounded-full bg-button px-5 text-sm
                        font-bold tracking-tight text-white shadow-[0_4px_10px_#3056ed1a] transition hover:bg-[#2243ce]
                        active:scale-95 sm:min-h-[3.35rem] sm:px-7 sm:text-base">
                    View projects <x-icon name="forward" class="size-[1.15rem] transition-transform motion-safe:group-hover:translate-x-0.5" />
                </a>
                <a href="{{ route('contact') }}"
                    class="inline-flex min-h-12 items-center justify-center gap-2.5 rounded-full border border-outline bg-card
                        px-5 text-sm font-bold tracking-tight transition hover:border-accent hover:text-accent
                        active:scale-95 sm:min-h-[3.35rem] sm:px-6 sm:text-base">
                    <x-icon name="mail" class="size-[1.1rem]" />
                    Contact me
                </a>
            </div>
            <div class="mt-4 flex flex-wrap items-center gap-x-6 text-[.925rem] font-semibold text-muted max-md:justify-center">
                <a href="{{ config('portfolio.social.GitHub') }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center gap-1 hover:text-accent">
                    <span class="mr-1 text-ink"><x-icon name="github" class="size-5" /></span> GitHub <x-icon name="external" class="size-4" />
                </a>
                <a href="{{ config('portfolio.social.LinkedIn') }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center gap-1 hover:text-accent">
                    <span class="mr-1 text-ink"><x-icon name="linkedin" class="size-5" /></span> LinkedIn <x-icon name="external" class="size-4" />
                </a>
            </div>
        </div>

        <x-portrait />
    </div>

    <x-tech-stack />

    <article id="projects" class="site-container my-10 grid items-center gap-5 rounded-3xl border border-accent/15 bg-wash p-6 sm:my-14 sm:grid-cols-[1fr_30%] sm:px-10 sm:py-8 lg:px-14">
        <div>
            <p class="text-xs font-extrabold tracking-[.14em] text-accent uppercase">Featured project</p>
            <h2 class="mt-2 text-3xl font-extrabold tracking-[-.05em] sm:text-4xl">Lab print booking<span class="text-accent">.</span></h2>
            <p class="mt-3 max-w-xl leading-relaxed text-pretty text-muted">
                @if (config('portfolio.static'))
                    I built a Laravel app to track print requests and apply a one-time discount at pickup. For now, classmates can request prints by email.
                @else
                    I built a way for classmates to book lab reports, save a ticket and get <strong class="whitespace-nowrap text-accent">{{ config('lab_prints.discount_percent') }}% off</strong> when they pick up their prints in class.
                @endif
            </p>
            <div class="mt-5 flex flex-wrap items-center gap-x-6 gap-y-2">
                <a href="{{ route('project') }}" class="print-action">See how it works <x-icon name="forward" class="size-5" /></a>
                <a href="{{ route('lab-prints.create') }}" class="print-link"><x-icon name="ticket" class="size-5 -rotate-12" /> {{ config('portfolio.static') ? 'Request a print' : 'Book a print' }}</a>
            </div>
        </div>
        <x-print-illustration class="mx-auto w-full max-w-72 max-sm:hidden" />
    </article>
</section>
