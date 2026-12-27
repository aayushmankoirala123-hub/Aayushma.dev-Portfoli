@props(['home' => false])

<section id="contact" aria-labelledby="contact-title" class="contact-sky relative isolate {{ $home ? 'min-h-[28rem]' : 'min-h-[min(75svh,45rem)]' }} overflow-hidden">
    <div class="site-container relative z-10 pt-14 pb-[min(50vw_+_3.5rem,20.75rem)] max-md:text-center md:pt-20 md:pb-36">
        <div @class(['grid items-start gap-10 md:grid-cols-2 lg:gap-20' => ! $home])>
            <div>
                <p class="mb-1 w-fit -rotate-3 font-pen text-3xl font-bold text-accent max-md:mx-auto">Say hello</p>
                @if ($home)
                    <h2 id="contact-title" class="text-[clamp(2.65rem,5.1vw,4.6rem)] leading-[1.04] font-extrabold tracking-[-.06em]">
                        Got a project <span class="block text-accent">in mind?</span>
                    </h2>
                    <p class="mt-4 max-w-sm leading-relaxed text-pretty text-muted max-md:mx-auto md:max-w-[43%] lg:text-lg">
                        Tell me what you’re building and where you could use a hand.
                    </p>
                @else
                    <h1 id="contact-title" class="text-[clamp(3.5rem,6vw,5.25rem)] leading-[1.1] font-bold tracking-[-.065em]">
                        Let’s talk<span class="text-accent">.</span>
                    </h1>
                    <p class="mt-4 max-w-[26rem] leading-relaxed text-pretty text-muted max-md:mx-auto lg:max-w-[29rem] lg:text-lg">
                        Have a project in mind or a spot on your team? I’m open to internships, junior roles, and collaborations.
                    </p>
                @endif

                <p id="contact-email" class="mt-5 text-base font-bold wrap-anywhere text-accent sm:text-lg">{{ config('portfolio.email') }}</p>

                <div class="mt-5 flex flex-wrap items-center gap-3 max-md:justify-center max-[360px]:gap-2 max-[360px]:[&>*]:px-3">
                    <a href="{{ $home ? route('contact') : 'mailto:'.config('portfolio.email') }}"
                        class="inline-flex min-h-12 items-center gap-2 rounded-full bg-button px-5 text-sm font-bold text-white
                            transition hover:bg-[#2243ce] active:scale-95 sm:min-h-13 sm:px-6 sm:text-base">
                        <x-icon name="mail" class="size-[1.15rem]" /> {{ $home ? 'Contact me' : 'Email me' }}
                    </a>
                    <button type="button" data-copy="{{ config('portfolio.email') }}" data-copied="Email address copied." aria-describedby="contact-email"
                        class="hidden min-h-12 cursor-pointer items-center gap-2 rounded-full border border-outline bg-card px-4
                            text-sm font-bold transition hover:border-accent hover:text-accent active:scale-95 js:inline-flex
                            sm:min-h-13 sm:px-5 sm:text-base">
                        <x-icon name="copy" class="size-[1.1rem]" /> Copy email
                    </button>
                </div>
                <p id="copy-status" role="status" class="absolute mt-3 max-w-full text-sm font-semibold wrap-anywhere max-md:inset-x-0"></p>
            </div>

            @unless ($home)
                @php
                    $drafts = [
                        'Project enquiry' => 'I’m building … and need help with … My target date is …',
                        'Internship or junior role' => 'Our team is hiring for … The role involves … Here’s the listing …',
                        'Collaboration' => 'I’m working on … Would you like to help with …?',
                        'Request a WhatsApp chat' => 'Could we talk on WhatsApp about …? Please reply by email to arrange a chat.',
                    ];
                @endphp
                <section class="rounded-3xl border border-rule bg-card p-6 text-left shadow-print lg:p-8" aria-labelledby="draft-title">
                    <h2 class="text-2xl font-bold tracking-tight" id="draft-title">Start a conversation</h2>
                    <p class="mt-2 text-sm leading-relaxed text-muted">Choose a draft to open in your email app. Edit it before sending.</p>
                    <ul class="mt-4 divide-y divide-rule">
                        @foreach ($drafts as $subject => $body)
                            <li>
                                <a class="flex items-center gap-3 py-4 font-bold hover:text-accent"
                                    href="mailto:{{ config('portfolio.email') }}?subject={{ rawurlencode($subject) }}&amp;body={{ rawurlencode('Hi Aayushman, ' . $body) }}">
                                    <x-icon :name="$loop->last ? 'whatsapp' : 'mail'" class="size-5 shrink-0 text-accent" />
                                    {{ $subject }} <x-icon name="forward" class="ml-auto size-4 shrink-0" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endunless
        </div>
    </div>

    <x-panorama />
</section>
