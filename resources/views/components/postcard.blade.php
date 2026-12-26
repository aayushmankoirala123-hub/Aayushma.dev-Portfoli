@props(['hasPhoto' => false, 'home' => false])

<div class="relative isolate mx-auto w-[min(78%,23rem)] md:w-[73%] md:translate-x-[6%]">
    <div aria-hidden="true" class="dot-paper pointer-events-none absolute -inset-x-[30%] -inset-y-[17%] -z-10"></div>
    <svg aria-hidden="true" viewBox="0 0 75 80"
        class="absolute -top-[9%] -right-[15%] w-[14%] overflow-visible fill-marker stroke-ink md:-top-[6%]
            md:-right-[20%] md:w-[16%]" stroke-width="3.2" stroke-linejoin="round">
        <path d="M27 2C31 22 34 27 52 32 34 36 30 42 26 62 23 41 19 36 2 32 19 27 24 22 27 2Z"/>
        <path d="M60 43Q62 58 74 61Q62 64 59 78Q57 65 46 61Q57 58 60 43Z"/>
    </svg>
    {{-- The arrow invites mouse users to flip the card. Touch users see the round button. --}}
    <span aria-hidden="true"
        class="absolute -left-[24%] bottom-[30%] hidden -rotate-12 font-pen text-2xl font-bold text-accent min-[70rem]:js:block">
        Flip me!
    </span>
    <svg aria-hidden="true"
        class="absolute -left-[18%] bottom-[14%] w-[13%] -rotate-6 overflow-visible fill-none stroke-accent
            md:-left-[19%] md:bottom-[11%] md:w-[16%] lg:-left-[23%] lg:w-[19%]" viewBox="0 0 122 97" stroke-linecap="round" stroke-linejoin="round" stroke-width="4">
        <path class="pen-loop" pathLength="1" d="M3 6C-1 44 52 89 65 56C73 37 46 30 44 51C40 96 97 102 117 44M91 55L118 41L120 70"/>
    </svg>

    <figure id="postcard"
        class="group relative rotate-[5deg] rounded-[4px] border border-black/5 bg-[#fffefa] p-[4.25%] pb-0
            text-[#151b29] shadow-print transition-transform duration-500 ease-out
            motion-safe:hover:rotate-[3deg] motion-safe:hover:-translate-y-1">
        <span aria-hidden="true"
            class="tape pointer-events-none absolute -top-[4%] left-[30%] z-10 aspect-[3.8] w-[40%] -rotate-[12deg]"></span>
        <div class="postcard-faces relative aspect-square">
            @if ($hasPhoto)
                <img src="{{ Vite::asset('resources/assets/images/logo2.jpeg') }}" width="540" height="540"
                    loading="{{ $home ? 'lazy' : 'eager' }}" decoding="async"
                    alt="Aayushman Koirala in Nepal" class="size-full object-cover object-[50%_25%]">
            @else
                <img src="{{ Vite::asset('resources/assets/images/nepal.webp') }}" width="540" height="540"
                    loading="{{ $home ? 'lazy' : 'eager' }}" decoding="async"
                    alt="Illustration of Nepal’s snowy Himalayas, a hillside stupa and colorful prayer flags" class="size-full object-cover">
            @endif

            {{-- The reverse is a hand-signed note and a live clock in Nepal time. --}}
            <div id="postcard-note" aria-hidden="true"
                class="absolute inset-0 flex flex-col justify-between bg-[#f7f3e8] p-[7%] text-left">
                <div class="flex items-center justify-between">
                    <span class="font-mono text-[clamp(.65rem,1.1vw,.95rem)] font-bold tracking-widest uppercase">Postcard · NP</span>
                    <svg aria-hidden="true" viewBox="0 0 48 48" class="w-[16%] rotate-6 border-2 border-dashed border-[#3056ed] p-1"><use href="#icon-brand"></use></svg>
                </div>
                <p
                    class="font-pen text-[clamp(1.18rem,2.4vw,2rem)] leading-[1.1] font-bold">Thanks for stopping by my little corner of the web!<br><span class="text-[#3056ed]">— Aayushman</span></p>
                <p
                    class="border-t border-black/20 pt-[5%] text-xs font-bold tracking-tight sm:text-sm">Local time in Nepal <time data-clock="Asia/Kathmandu" class="block font-mono text-base"></time></p>
            </div>
        </div>
        <button id="flip-card" aria-label="Flip postcard to read a note" aria-controls="postcard-note" aria-expanded="false" type="button"
            class="absolute inset-0 hidden cursor-pointer rounded-sm focus-visible:outline-[#3056ed] js:block">
            <span
                class="absolute right-[7%] bottom-[18%] grid size-9 place-items-center rounded-full bg-white text-[#151b29]
                    opacity-0 shadow-md transition-opacity group-focus-within:opacity-100 group-hover:opacity-100
                    pointer-coarse:opacity-100">
                <x-icon name="rotate" class="size-[1.1rem]" />
            </span>
        </button>
        <figcaption class="flex items-center justify-between gap-2 px-[3%] py-[3.5%]">
            <span class="flex items-center gap-1.5 font-pen text-[clamp(1.25rem,2vw,1.85rem)] leading-none font-bold">
                <x-icon name="pin" class="size-[.8em] text-[#3056ed]" /> Based in Nepal
            </span>
            {{-- Keep the mountain sketch decorative so the location is read once. --}}
            <svg aria-hidden="true" viewBox="0 0 115 43" class="w-[29%] fill-none stroke-current" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 37 24 16l9 9L55 2l24 25 10-11 22 20M15 32l11-10m-4 13 11-10m7-6 8-4 1 6 7-8 7 7 1-5 7 4m1 15 7-7m3-3 6 1 3-3 6 4"/>
                <path d="M37 33l10-11m-2 10 7-9m-2 9 4-5m-29 9 4-4m50 2 6-7m-1 7 5-6M4 39q60-5 106 0" stroke-width="1.7"/>
            </svg>
        </figcaption>
    </figure>
</div>
