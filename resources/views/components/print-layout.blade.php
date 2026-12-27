@props(['title', 'owner' => false])

<x-layout :online-prints="config('portfolio.static') ? config('portfolio.online_prints') : null">
    <x-slot:metadata>
        @if (config('portfolio.static'))
            <x-seo />
        @else
            <title>{{ $title }} | {{ config('portfolio.name') }}</title>
            @if (request()->routeIs('lab-prints.create'))
                <meta name="description" content="Book a printed lab report with Aayushman Koirala. Show your ticket in class for {{ config('lab_prints.discount_percent') }}% off and pay at pickup.">
                <link rel="canonical" href="{{ config('portfolio.url') }}lab-prints">
            @else
                {{-- Keep private tickets and the print desk out of search results. --}}
                <meta name="robots" content="noindex,nofollow">
            @endif
        @endif
    </x-slot:metadata>

    <x-slot:pageHeader>
        <header class="border-b border-rule print:hidden">
            <div class="site-container flex min-h-(--header) items-center justify-between gap-1">
                <x-brand />
                <div class="flex items-center gap-1 sm:gap-4">
                    <x-theme-toggle />
                    @if ($owner)
                        <form method="POST" action="{{ route('lab-prints.logout') }}">
                            @csrf
                            <button class="min-h-11 cursor-pointer text-sm font-bold hover:text-accent">Sign out</button>
                        </form>
                    @else
                        <a href="{{ route('home') }}" class="hidden items-center gap-2 rounded-full border border-outline px-5 py-2.5 text-sm font-bold transition-colors hover:border-accent hover:text-accent sm:flex">
                            <x-icon name="forward" class="size-4 rotate-180" /> Portfolio
                        </a>
                    @endif
                </div>
            </div>
        </header>
    </x-slot:pageHeader>

    <div class="site-container grid min-h-[calc(100svh-var(--header)-5rem)] grid-cols-1 items-center py-9 sm:py-14 print:block print:min-h-0 print:py-0">
        {{ $slot }}
    </div>

    <x-slot:pageFooter>
        <footer class="site-container flex min-h-19 flex-wrap items-center justify-between gap-x-4 border-t border-rule text-sm font-semibold text-muted print:hidden">
            <a class="py-3 hover:text-accent" href="{{ route('contact') }}">Contact Aayushman</a>
            @if (config('portfolio.static'))
                @if (config('portfolio.online_prints'))
                    <a class="py-3 hover:text-accent" href="{{ route('dashboard') }}">Owner sign in</a>
                @else
                    <a class="py-3 hover:text-accent" href="{{ route('home') }}">Back to portfolio</a>
                @endif
            @elseif ($owner || request()->routeIs('lab-prints.login', 'dashboard'))
                <a class="py-3 hover:text-accent" href="{{ route('lab-prints.create') }}">Book a print</a>
            @else
                <a class="py-3 hover:text-accent" href="{{ route('lab-prints.desk') }}">Owner sign in</a>
            @endif
        </footer>
    </x-slot:pageFooter>
</x-layout>
