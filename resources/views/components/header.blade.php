{{-- Laravel knows the active page even before JavaScript loads. --}}
<header class="sticky top-0 z-40 border-b border-rule bg-paper/95 backdrop-blur-md transition-shadow
    data-[scrolled]:shadow-[0_4px_18px_#1019330a] max-md:not-js:static">
    <div class="site-container relative flex min-h-(--header) flex-wrap items-center justify-between
        md:grid md:grid-cols-[1fr_auto_1fr]">
        <x-brand />

        <nav id="navigation" aria-label="Main" data-open="false"
            class="order-last flex w-full flex-wrap justify-between text-[0.97rem] font-semibold tracking-[-0.02em] md:order-none
                md:w-auto md:items-center md:gap-3 md:max-lg:text-sm lg:gap-7 xl:gap-10 max-md:js:absolute max-md:js:inset-x-0
                max-md:js:top-[calc(100%+8px)] max-md:js:max-h-[70svh] max-md:js:flex-col max-md:js:overflow-auto
                max-md:js:rounded-2xl max-md:js:border max-md:js:border-rule max-md:js:bg-card max-md:js:p-3
                max-md:js:shadow-xl max-md:js:transition-[opacity,translate]
                max-md:js:data-[open=false]:transition-[opacity,translate,visibility]
                max-md:js:data-[open=false]:invisible max-md:js:data-[open=false]:-translate-y-2
                max-md:js:data-[open=false]:opacity-0">
            @foreach (config('portfolio.navigation') as $page => $label)
                <a href="{{ route($page) }}" @if (request()->routeIs($page)) aria-current="page" @endif
                    class="group relative flex min-h-11 items-center rounded-md transition-colors hover:text-accent
                        aria-[current]:text-accent max-md:js:px-3 max-md:js:aria-[current]:bg-wash">
                    {{ $label }}
                    <svg viewBox="0 0 56 7" preserveAspectRatio="none"
                        class="absolute inset-x-0 bottom-1 hidden h-1.5 w-full origin-left scale-x-0 fill-current
                            transition-transform group-aria-[current]:scale-x-100 md:block" aria-hidden="true">
                        <path d="M1 4Q24 -1 54 2Q58 3 54 5Q23 3 2 7Q0 7 1 4Z"/>
                    </svg>
                </a>
            @endforeach
        </nav>

        <div class="flex items-center gap-1 justify-self-end max-[360px]:gap-0 sm:gap-3 lg:gap-5">
            <x-theme-toggle />
            {{-- Keep a tap target beside the theme switch even when the mobile menu is closed. --}}
            <a href="{{ route('lab-prints.create') }}" aria-label="Lab prints" title="Lab prints"
                @if (request()->routeIs('lab-prints.create')) aria-current="page" @endif
                class="group inline-flex min-h-11 items-center justify-center gap-2 rounded-full bg-ink px-5 text-[0.95rem]
                    font-bold tracking-tight text-paper transition hover:bg-button hover:text-white
                    active:scale-95 max-sm:size-11 max-sm:px-0 md:max-lg:px-3 aria-[current]:bg-button aria-[current]:text-white">
                <x-icon name="ticket" class="size-5 -rotate-12 motion-safe:transition-transform motion-safe:group-hover:rotate-0" />
                <span class="max-sm:hidden">Lab prints</span>
            </a>
            <button id="menu-toggle" type="button" aria-controls="navigation" aria-expanded="false" aria-label="Open menu"
                class="group hidden size-11 cursor-pointer items-center justify-center rounded-full hover:bg-wash
                    max-md:js:flex">
                <x-icon name="menu" class="size-6 group-aria-expanded:hidden" />
                <x-icon name="close" class="hidden size-6 group-aria-expanded:block" />
            </button>
        </div>
    </div>
</header>
