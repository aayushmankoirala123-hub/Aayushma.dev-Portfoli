{{-- The homepage image loads immediately. The other photo belongs to About Me. --}}
<div class="relative isolate mx-auto w-[min(78%,22.5rem)] md:w-[78%] md:translate-x-[3%]">
    <div class="dot-paper pointer-events-none absolute -inset-x-[30%] -inset-y-[13%] -z-10" aria-hidden="true"></div>
    <figure class="relative rotate-4 rounded-xl border border-black/5 bg-[#fffefa] p-[3.5%] pb-0 text-[#151a27] shadow-print motion-safe:transition-transform motion-safe:duration-500 motion-safe:hover:rotate-2">
        <span aria-hidden="true" class="tape absolute -top-[3.5%] left-[30%] z-10 aspect-[4/1] w-[40%] -rotate-9"></span>
        <img src="{{ Vite::asset('resources/assets/images/MY-photo.jpeg') }}" width="760" height="1280"
            alt="Aayushman Koirala" fetchpriority="high" class="aspect-[.92] w-full rounded-md object-cover object-[50%_22%]">
        <figcaption class="flex items-center justify-between gap-3 px-2 py-[4%] font-pen text-2xl leading-none font-bold max-[380px]:gap-1 max-[380px]:text-lg lg:text-[1.85rem]">
            <span class="inline-flex items-center gap-1.5"><x-icon name="pin" class="size-[.8em] text-[#3056ed]" /> Based in Nepal</span>
            <svg aria-hidden="true" viewBox="0 0 100 40" class="w-[26%] fill-none stroke-current" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.6">
                <path d="M3 34 20 15l10 10L49 3l23 23 10-10 15 18M16 27l5-5m13 6 12-14 4 4 5-5 7 9m5 9 7-7M6 37q45-5 87 0"/>
            </svg>
        </figcaption>
    </figure>
    <svg aria-hidden="true" viewBox="0 0 76 80" class="absolute -top-[7%] -right-[13%] w-[16%] fill-marker stroke-ink" stroke-width="3.2" stroke-linejoin="round">
        <path d="M27 2C31 22 34 27 52 32 34 36 30 42 26 62 23 41 19 36 2 32 19 27 24 22 27 2Z"/>
        <path d="M60 43Q62 58 74 61Q62 64 59 78Q57 65 46 61Q57 58 60 43Z"/>
    </svg>
</div>
