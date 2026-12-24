<x-layout>
    <section id="contact" aria-labelledby="contact-title" class="contact-sky relative isolate min-h-[min(75svh,45rem)] overflow-hidden">
        <div class="site-container relative z-10 pt-14 pb-[min(50vw_+_3.5rem,20.75rem)] max-md:text-center md:pt-[clamp(5rem,11vh,9rem)] md:pb-36">
            <p class="mb-1 w-fit -rotate-3 font-pen text-3xl font-bold text-accent max-md:mx-auto">Say hello</p>
            <h1 id="contact-title" class="text-[clamp(3.5rem,6vw,5.25rem)] leading-[1.1] font-bold tracking-[-.065em]">
                Let’s talk<span class="text-accent">.</span>
            </h1>
            <p class="mt-4 max-w-[26rem] leading-relaxed text-pretty text-muted max-md:mx-auto md:max-w-[47%] lg:max-w-[29rem] lg:text-lg">
                Have a project in mind or a spot on your team? I’m open to internships, junior roles, and collaborations.
            </p>

            <p id="contact-email" class="mt-5 text-base font-bold wrap-anywhere text-accent sm:text-lg">{{ config('portfolio.email') }}</p>

            <div class="mt-5 flex flex-wrap items-center gap-3 max-md:justify-center max-[360px]:gap-2 max-[360px]:[&>*]:px-3">
                <a href="mailto:{{ config('portfolio.email') }}"
                    class="inline-flex min-h-12 items-center gap-2 rounded-full bg-button px-5 text-sm font-bold text-white
                        transition hover:bg-[#2243ce] active:scale-95 sm:min-h-13 sm:px-6 sm:text-base">
                    <x-icon name="mail" class="size-[1.15rem]" /> Email me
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

        <x-panorama />
    </section>
</x-layout>
