{{-- GitHub Pages has no server to accept a booking. The message is sent in the student's own email app. --}}
@php
    $email = config('portfolio.email');
    $message = rawurlencode("Hi Aayushman,\n\nLab report title: \nNumber of copies: \nName: \n");
@endphp
<x-layout>
    <section class="site-container grid items-center gap-10 py-14 md:min-h-[36rem] md:grid-cols-[1.15fr_1fr] md:gap-16 md:py-24">
        <div>
            <p class="w-fit -rotate-2 font-pen text-3xl font-bold text-accent">For my classmates</p>
            <h1 class="mt-4 text-section leading-tight font-bold tracking-[-.065em]">Lab report prints<span class="text-accent">.</span></h1>
            <p class="mt-5 max-w-lg text-pretty text-muted leading-relaxed sm:text-lg">
                Email me your name, report title and number of copies. I’ll reply to confirm your request and arrange pickup in class.
            </p>
            <p class="mt-4 max-w-lg leading-relaxed text-muted">
                I’m using email confirmations in place of tickets for now. Show me my reply at pickup and I’ll take
                <strong class="whitespace-nowrap text-accent">{{ config('lab_prints.discount_percent') }}% off</strong> the price I quote you.
            </p>
            <a href="mailto:{{ $email }}?subject=Lab%20print%20request&amp;body={{ $message }}" class="print-action mt-7">
                <x-icon name="mail" class="size-5" /> Write an email
            </a>
            <p class="mt-4 text-sm text-muted">Or email <a class="font-bold text-accent wrap-anywhere hover:underline" href="mailto:{{ $email }}">{{ $email }}</a></p>
        </div>
        <div class="relative">
            <span aria-hidden="true" class="dot-paper absolute inset-0"></span>
            <x-print-illustration class="relative mx-auto w-full max-w-[24rem]" />
        </div>
    </section>
</x-layout>
