@props(['home' => false])

{{-- Edit these lists to update the page. Each group below uses the same HTML. --}}
@php
    $skills = [
        'Frontend' => [
            'icon' => 'frontend',
            'example' => 'The portfolio uses reusable Blade sections, responsive layouts and a keyboard-friendly project dialog.',
            'tools' => ['HTML5', 'CSS', 'Tailwind CSS', 'JavaScript (ES6+)', 'React', 'Blade'],
        ],
        'Backend' => [
            'icon' => 'server',
            'example' => 'The print service checks booking details and keeps payment actions behind an owner sign-in.',
            'tools' => ['PHP', 'Laravel', 'Node.js', 'Express', 'REST APIs', 'Authentication'],
        ],
        'Databases' => [
            'icon' => 'database',
            'example' => 'A unique ticket code and a single database update prevent two devices from applying the same discount twice.',
            'tools' => ['SQL', 'SQLite', 'Cloudflare D1', 'Relational database design'],
        ],
        'Tools & workflow' => [
            'icon' => 'branch',
            'example' => 'I test the booking flow with Pest and Node.js, then use GitHub Pages to publish the portfolio.',
            'tools' => ['Git', 'GitHub', 'VS Code', 'Chrome DevTools', 'Pest', 'SEO basics'],
        ],
    ];

    $learning = [
        'Managing state in React',
        'Handling errors in REST APIs',
        'Modeling relationships in SQL',
    ];
@endphp

@unless ($home)
    @include('skills-workbench')
@else
<section id="skills" aria-labelledby="skills-title" class="grid items-center border-y border-rule bg-wash/45 py-12 md:py-20">
    <div class="site-container grid gap-y-6 lg:grid-cols-[.88fr_1.12fr] lg:items-center lg:gap-x-14">
        <div class="lg:self-end">
            <h2 id="skills-title" class="text-section leading-tight font-bold tracking-[-.065em]">Skills<span class="text-accent">.</span></h2>
            <p class="mt-4 max-w-md leading-relaxed text-pretty text-muted lg:text-lg">
                I use Blade and Tailwind CSS to build pages, Laravel to handle requests, and SQL to store and retrieve data.
            </p>
            <a href="{{ route('skills') }}" class="print-link mt-2">
                View skills page <x-icon name="forward" class="size-4" />
            </a>
            <a href="{{ route('certificates') }}"
                class="group mt-4 flex w-fit min-w-60 items-center justify-between gap-7 rounded-3xl border border-rule bg-card p-4 pr-5 transition-colors hover:border-[#c79cff]">
                <x-certificate-count />
                <x-icon name="forward" class="size-5 text-muted group-hover:text-[#9810fa] motion-safe:transition-transform motion-safe:group-hover:translate-x-1" />
            </a>
        </div>

        <dl class="divide-y divide-rule rounded-3xl border border-rule bg-card p-5 sm:p-8 lg:col-start-2 lg:row-span-2 lg:row-start-1">
            @foreach ($skills as $category => $skill)
                <div class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 py-5 first:pt-0 last:pb-0">
                    <dt class="contents">
                        <span class="row-span-2 mt-1 grid size-11 place-items-center rounded-xl bg-wash text-accent">
                            <x-icon :name="$skill['icon']" class="size-[1.35rem]" />
                        </span>
                        <span class="text-lg font-bold tracking-tight">{{ $category }}</span>
                    </dt>
                    <dd class="col-start-2 leading-relaxed text-pretty text-muted">
                        {{ implode(' · ', $skill['tools']) }}
                    </dd>
                </div>
            @endforeach
        </dl>

        <div id="learning" class="scroll-mt-6 border-t border-rule pt-7 outline-none lg:self-start lg:border-none lg:pt-2">
            <p class="relative w-fit -rotate-2 font-pen text-[1.85rem] leading-none font-bold text-accent">
                Currently learning
                <svg viewBox="0 0 200 12" aria-hidden="true" class="absolute -bottom-2 left-0 w-full fill-marker">
                    <path d="M1 7Q116 -5 199 7Q202 11 194 10Q120 3 2 11Z"/>
                </svg>
            </p>
            <ul class="mt-6 space-y-2.5 text-base font-medium text-muted">
                @foreach ($learning as $topic)
                    <li class="flex items-center gap-2.5">
                        <x-icon name="forward" class="size-4 text-accent" /> {{ $topic }}
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</section>
@endunless
