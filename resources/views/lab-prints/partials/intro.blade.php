<div class="relative max-md:text-center">
    <p class="-rotate-3 font-pen text-[1.85rem] leading-none font-bold text-accent sm:text-4xl">For my classmates</p>
    <h1 class="mt-4 text-[clamp(2.75rem,5.85vw,5.25rem)] leading-[1.02] font-[780] tracking-[-.065em]">
        Lab report
        <span class="relative inline-block text-accent md:block md:w-fit">prints.<svg aria-hidden="true" viewBox="0 0 230 16" preserveAspectRatio="none"
            class="absolute -bottom-[.14em] left-0 h-[.17em] w-full fill-marker">
            <path d="M2 8Q78 -6 225 5Q232 6 228 11Q125 4 4 15Q-2 15 2 8M51 15Q140 4 211 13L211 16Q149 11 51 16"/>
        </svg></span>
    </h1>
    <p class="mt-6 max-w-sm text-pretty text-muted max-md:mx-auto sm:text-lg">
        @if (config('portfolio.static'))
            Save a ticket and show it to me in class for
        @else
            Show me your ticket in class for
        @endif
        <strong class="font-extrabold whitespace-nowrap text-accent">{{ config('lab_prints.discount_percent') }}% off</strong>.
        I’ll confirm the price when you pick up your copies.
    </p>
    <div class="relative mt-3 max-md:hidden">
        <span class="dot-paper absolute inset-0" aria-hidden="true"></span>
        <x-print-illustration class="relative w-full max-w-[21.5rem]" />
    </div>
</div>
