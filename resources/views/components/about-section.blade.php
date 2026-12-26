@props(['home' => false])

<section aria-labelledby="about-title" class="overflow-clip">
    <div class="site-container grid items-center gap-14 py-12 md:min-h-[38rem] md:grid-cols-[1.15fr_1fr] md:gap-8 md:py-20 lg:py-24">
        <div class="relative z-10">
            @if ($home)
                <h2 id="about-title" class="text-section leading-tight font-bold tracking-[-.065em]">About me<span class="text-accent">.</span></h2>
            @else
                <h1 id="about-title" class="text-section leading-tight font-bold tracking-[-.065em]">About me<span class="text-accent">.</span></h1>
            @endif
            <div class="mt-5 max-w-xl space-y-4 leading-[1.7] text-pretty text-muted lg:text-[1.08rem]">
                <p>I’m Aayushman, a BITM student in Nepal. I like following a single action through an app, from a click in the browser to a row in a database.</p>
                <p>When I rebuilt this site, I tried browsing with JavaScript turned off. That one test changed how I write pages. Now I start with working links and readable content, then add the interactions.</p>
                <p>I’m looking for an internship or junior developer role where I can learn through code reviews and build features people use every day.</p>
            </div>
            <div class="mt-7 flex items-start gap-3 border-t border-rule pt-6">
                <x-icon name="education" class="size-6 shrink-0 text-accent" />
                <div>
                    <p class="font-bold tracking-tight">Bachelor of Information Technology Management (BITM)</p>
                    <p class="mt-1 text-sm font-medium text-muted">In progress · Nepal</p>
                </div>
            </div>
            <div class="mt-7 flex flex-wrap items-center gap-x-6 gap-y-2">
                <a href="{{ route($home ? 'about' : 'contact') }}" class="print-action">
                    {{ $home ? 'More about me' : 'Get in touch' }} <x-icon :name="$home ? 'forward' : 'mail'" class="size-5" />
                </a>
                <a href="{{ route('skills') }}" class="print-link">Explore my skills <x-icon name="forward" class="size-4" /></a>
            </div>
        </div>

        {{-- Replace logo2.jpeg with your photo. The signed postcard is the fallback
             while the file still contains a copy of the original site logo. --}}
        @php
            $photo = resource_path('assets/images/logo2.jpeg');
            $placeholder = resource_path('assets/images/logo.jpeg');
            $hasPhoto = is_file($photo) && filesize($photo) > 0
                && (! is_file($placeholder) || filesize($photo) !== filesize($placeholder)
                    || ! Illuminate\Support\Facades\File::hasSameHash($photo, $placeholder));
        @endphp
        <x-postcard :has-photo="$hasPhoto" :home="$home" />
    </div>
</section>
