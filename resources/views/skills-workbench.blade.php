{{-- The homepage and this page use the same lists from the skills component. --}}
<section id="skills" aria-labelledby="skills-title" class="site-container py-12 sm:py-16">
    <header class="flex flex-wrap items-end justify-between gap-6">
        <div>
            <p class="mb-2 w-fit -rotate-2 font-pen text-3xl font-bold text-accent">From interface to database</p>
            <h1 id="skills-title" class="text-section leading-tight font-bold tracking-[-.065em]">Skills<span class="text-accent">.</span></h1>
            <p class="mt-3 max-w-xl text-pretty leading-relaxed text-muted sm:text-lg">Here’s how I put the pieces together in my portfolio and the print service I built for classmates.</p>
        </div>
        <a href="{{ route('certificates') }}" class="flex items-center gap-6 rounded-3xl border border-rule bg-card p-4 pr-5 hover:border-accent">
            <x-certificate-count />
            <x-icon name="forward" class="size-5 text-muted" />
        </a>
    </header>

    <div class="mt-10 grid gap-6 lg:grid-cols-[minmax(0,1fr)_18rem]">
        <div class="grid gap-4 sm:grid-cols-2">
            @foreach ($skills as $category => $skill)
                <article class="flex min-w-0 flex-col rounded-3xl border border-rule bg-card p-6 md:p-7">
                    <div class="flex items-center justify-between">
                        <div class="grid size-12 place-items-center rounded-2xl bg-wash text-accent">
                            <x-icon :name="$skill['icon']" class="size-6" />
                        </div>
                        <span class="font-pen text-3xl font-bold text-accent" aria-hidden="true">0{{ $loop->iteration }}</span>
                    </div>
                    <h2 class="mt-5 text-2xl font-bold tracking-[-.045em]">{{ $category }}</h2>
                    <p class="mt-2 grow leading-relaxed text-pretty text-muted">{{ $skill['example'] }}</p>
                    <ul class="mt-6 flex flex-wrap gap-2" aria-label="{{ $category }} skills">
                        @foreach ($skill['tools'] as $tool)
                            <li class="rounded-lg bg-wash px-2.5 py-1.5 text-sm font-semibold">{{ $tool }}</li>
                        @endforeach
                    </ul>
                </article>
            @endforeach
        </div>
        <aside id="learning" class="relative isolate flex flex-col self-start overflow-hidden rounded-3xl bg-[var(--footer)] p-7 text-white lg:sticky lg:top-24">
            <span class="dot-paper pointer-events-none absolute inset-0 -z-10 opacity-20" aria-hidden="true"></span>
            <p class="w-fit -rotate-2 font-pen text-2xl font-bold text-marker">My study list</p>
            <h2 class="mt-3 text-[1.65rem] leading-tight font-bold tracking-tight">Currently learning</h2>
            <ul class="mt-4 divide-y divide-white/20">
                @foreach ($learning as $topic)
                    <li class="flex items-start gap-3 py-4 leading-relaxed">
                        <span class="mt-2 size-2 shrink-0 rounded-full bg-marker" aria-hidden="true"></span>
                        {{ $topic }}
                    </li>
                @endforeach
            </ul>
            <a href="{{ route('project') }}" class="mt-5 inline-flex min-h-12 items-center justify-center gap-2 rounded-full bg-white px-4 font-bold text-[#131c31] hover:bg-marker">
                See my projects <x-icon name="forward" class="size-4" />
            </a>
        </aside>
    </div>
</section>
