@props(['local' => false])
<x-layout>
    <x-slot:metadata>
        <title>Print dashboard | {{ config('portfolio.name') }}</title>
        <meta name="robots" content="noindex,nofollow">
        <meta name="referrer" content="same-origin">
        @if ($local)
            <meta http-equiv="Content-Security-Policy" content="connect-src 'none'; form-action 'none'; base-uri 'none'; object-src 'none'">
        @endif
    </x-slot:metadata>

    <x-slot:pageHeader>
        <header class="border-b border-rule bg-paper print:hidden">
            <div class="site-container flex min-h-(--header) items-center justify-between gap-1">
                <x-brand />
                <div class="flex items-center gap-2 sm:gap-5">
                    <x-theme-toggle />
                    <button id="desk-logout" type="button" hidden class="print-link cursor-pointer">{{ $local ? 'Lock' : 'Sign out' }}</button>
                </div>
            </div>
        </header>
    </x-slot:pageHeader>

    <div class="site-container grid min-h-[calc(100svh-var(--header)-5rem)] grid-cols-1 items-center py-8 sm:py-12">
        {{ $slot }}
    </div>

    <x-slot:pageFooter>
        <footer class="site-container flex min-h-19 items-center justify-between border-t border-rule text-sm text-muted">
            <a href="{{ route('home') }}" class="print-link">Portfolio</a>
            <a href="{{ route('lab-prints.create') }}" class="print-link">Booking page <x-icon name="forward" class="size-4" /></a>
        </footer>
    </x-slot:pageFooter>
</x-layout>
