<footer class="site-footer bg-[var(--footer)] text-[#b9c5dc]">
    <div class="site-container">
        <div class="grid grid-cols-2 gap-x-5 gap-y-8 py-10 sm:gap-x-9 md:py-12
            lg:grid-cols-[1.45fr_.8fr_1fr_auto] lg:gap-x-8 xl:gap-x-14">
            {{-- Brand and availability --}}
            <div class="col-span-2 sm:col-span-1 lg:col-auto">
                <a href="{{ route('home') }}" aria-label="Aayushman.dev home" class="inline-flex min-h-11 items-center gap-2.5 rounded-lg text-2xl font-extrabold tracking-[-.055em] text-white">
                    <x-icon name="brand" class="size-10" />
                    <span>Aayushman<span class="text-[#94adff]">.dev</span></span>
                </a>
                <p class="mt-4 max-w-[17rem] leading-relaxed text-pretty">Full-stack developer and BITM student based in Nepal.</p>
                <a href="{{ route('contact') }}" class="mt-5 inline-flex items-center gap-2 rounded-full border border-emerald-300/20 bg-emerald-400/10
                    px-3.5 py-2 text-sm font-semibold text-emerald-300 transition-colors hover:border-emerald-300/60">
                    <span aria-hidden="true" class="size-2 rounded-full bg-emerald-400"></span> Open to work
                </a>
            </div>

            <nav aria-labelledby="quick-links" class="sm:max-lg:col-start-1 sm:max-lg:row-start-2">
                <h2 id="quick-links" class="mb-4 text-[.8125rem] font-bold tracking-[.14em] text-white uppercase">Quick links</h2>
                <ul class="footer-list">
                    @foreach (config('portfolio.navigation') as $page => $label)
                        <li><a href="{{ route($page) }}">{{ $label }}</a></li>
                    @endforeach
                </ul>
            </nav>

            <nav aria-labelledby="explore-links" class="sm:max-lg:col-start-2 sm:max-lg:row-start-2">
                <h2 id="explore-links" class="mb-4 text-[.8125rem] font-bold tracking-[.14em] text-white uppercase">Explore</h2>
                <ul class="footer-list">
                    <li>
                        <a href="{{ config('portfolio.repository') }}" class="inline-flex" target="_blank" rel="noopener noreferrer">
                            Site source <x-icon name="external" class="size-4" />
                        </a>
                    </li>
                    <li>
                        <a href="{{ config('portfolio.social.GitHub') }}?tab=repositories" class="inline-flex" target="_blank" rel="noopener noreferrer">
                            Repositories <x-icon name="external" class="size-4" />
                        </a>
                    </li>
                </ul>
            </nav>

            <div class="col-span-2 sm:col-span-1 sm:max-lg:col-start-2 sm:max-lg:row-start-1 lg:col-auto">
                <h2 class="mb-4 text-[.8125rem] font-bold tracking-[.14em] text-white uppercase">Connect with me</h2>
                <address class="not-italic">
                    <a id="email-link" href="mailto:{{ config('portfolio.email') }}"
                        class="inline-flex min-h-11 max-w-full items-center gap-2 text-[.925rem] transition-colors hover:text-white">
                        <x-icon name="mail" class="size-[1.125rem] shrink-0 text-[#94adff]" />
                        <span class="wrap-anywhere">{{ config('portfolio.email') }}</span>
                    </a>
                </address>

                {{-- GitHub and LinkedIn are also linked in the introduction. --}}
                <ul class="mt-3 flex flex-wrap gap-3" aria-label="Social profiles">
                    @foreach (config('portfolio.social') as $network => $url)
                        <li>
                            <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="social-link" aria-label="{{ $network }}">
                                <x-icon :name="strtolower($network)" class="size-5" />
                            </a>
                        </li>
                    @endforeach
                </ul>

                @if (config('portfolio.whatsapp'))
                    <a id="whatsapp" href="https://wa.me/{{ config('portfolio.whatsapp') }}" target="_blank" rel="noopener noreferrer"
                        class="mt-5 inline-flex min-h-12 w-full max-w-72 items-center justify-center gap-2 rounded-xl bg-[#0e7668]
                            px-5 font-bold text-white transition-colors hover:bg-[#0b665b]">
                        <x-icon name="whatsapp" class="size-5" /> Message on WhatsApp
                    </a>
                @endif
            </div>
        </div>

        {{-- The clock shows Nepal time for visitors in every time zone. --}}
        <div class="flex flex-col items-center justify-between gap-x-6 gap-y-3 border-t border-white/15 py-4 text-sm md:flex-row">
            <small class="text-sm">© {{ now('Asia/Kathmandu')->year }} {{ config('portfolio.name') }}</small>
            <span class="inline-flex items-center gap-2">
                <x-icon name="clock" class="size-4 text-[#94adff]" />
                Nepal <span class="text-white/50" aria-hidden="true">·</span>
                <time data-clock="Asia/Kathmandu" class="font-medium tabular-nums" datetime="{{ now()->toAtomString() }}">
                    {{ now('Asia/Kathmandu')->format('g:i A') }}
                </time>
            </span>
            <a href="#main" class="group inline-flex min-h-11 items-center gap-3 rounded-full font-semibold text-white">
                Back to top
                <span class="grid size-10 place-items-center rounded-full border border-white/25 transition group-hover:border-white/40 group-hover:bg-white/10">
                    <x-icon name="up" class="size-[1.15rem] motion-safe:transition-transform motion-safe:group-hover:-translate-y-0.5" />
                </span>
            </a>
        </div>
    </div>
</footer>
