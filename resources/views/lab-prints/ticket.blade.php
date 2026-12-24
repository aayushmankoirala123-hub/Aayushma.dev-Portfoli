@php
    $owner = $owner ?? false;
    $paid = $ticket->redeemed_at !== null;
    $title = $paid ? 'Lab print receipt' : 'Lab print ticket';
@endphp

<x-print-layout :title="$title" :owner="$owner">
    <div class="mx-auto w-full min-w-0 max-w-lg">
        <div class="mb-6 text-center print:hidden">
            @if ($status === 'Active')
                <h1 class="print-title">{{ $ticket->ready_at ? 'Ready for pickup!' : 'Your ticket is ready!' }}</h1>
                <p class="mt-2 text-pretty text-muted">Save your ticket now. Show it to me in class to get your discount at pickup.</p>
            @elseif ($status === 'Expired')
                <h1 class="print-title">This ticket expired</h1>
                <p class="mt-2 text-muted">Book again to get a new discount code.</p>
            @else
                <h1 class="print-title">{{ $owner ? 'Payment receipt' : 'Picked up. Thank you!' }}</h1>
                <p class="mt-2 text-muted">This ticket has been redeemed.</p>
            @endif
        </div>

        <article id="pickup-ticket" data-kind="{{ $paid ? 'receipt' : 'ticket' }}" class="overflow-hidden rounded-3xl border border-rule bg-card shadow-print">
            <div class="flex flex-wrap items-center justify-between gap-2 bg-wash px-5 py-5 sm:px-8">
                <h2 class="flex items-center gap-2 text-lg font-extrabold tracking-tight">
                    <x-icon name="ticket" class="size-6 -rotate-12 text-accent" /> {{ $title }}
                </h2>
                <span data-discount class="-rotate-3 rounded-lg bg-marker px-3 py-1 font-bold text-[#151a27]">{{ $ticket->discount_percent }}% off</span>
            </div>
            <div class="p-5 sm:px-8 sm:py-6">
                <dl class="grid grid-cols-[1fr_auto] gap-4">
                    <div>
                        <dt class="text-sm text-muted">Name</dt>
                        <dd data-name class="mt-1 font-bold wrap-anywhere">{{ $ticket->name }}</dd>
                    </div>
                    <div class="text-right">
                        <dt class="text-sm text-muted">Copies</dt>
                        <dd data-copies class="mt-1 font-bold">{{ $ticket->copies }}</dd>
                    </div>
                    <div class="col-span-2">
                        <dt class="text-sm text-muted">Lab report</dt>
                        <dd data-report class="mt-1 font-bold wrap-anywhere">{{ $ticket->report }}</dd>
                    </div>
                </dl>
                @if ($ticket->redeemed_at)
                    <div data-payment class="mt-4">
                        <x-print-totals :totals="$ticket->totals($ticket->price_rupees)" :discount="$ticket->discount_percent" :paid="true" />
                    </div>
                @endif
            </div>

            {{-- Keep the code large enough to read from a phone screen at pickup. --}}
            <div class="relative mx-1 border-t-2 border-dashed border-outline text-center">
                <span class="absolute -top-4 -left-5 size-8 rounded-full border border-rule bg-paper" aria-hidden="true"></span>
                <span class="absolute -top-4 -right-5 size-8 rounded-full border border-rule bg-paper" aria-hidden="true"></span>
                <div class="px-3 py-6">
                    <p data-status class="text-xs font-bold tracking-[.15em] text-muted uppercase">{{ $status }} · Single use</p>
                    <p class="my-2 font-mono text-[clamp(1.25rem,6.3vw,2rem)] font-bold tracking-wide text-accent select-all" id="ticket-code">{{ $ticket->displayCode() }}</p>
                    <p data-date class="text-sm text-muted">
                        {{ $ticket->redeemed_at ? 'Redeemed' : ($status === 'Active' ? 'Valid until' : 'Expired') }}
                        {{ ($ticket->redeemed_at ?? $ticket->expires_at)->setTimezone('Asia/Kathmandu')->format('j M Y, g:i A') }} Nepal time
                    </p>
                    <p class="mt-3 text-sm font-bold">Aayushman.dev</p>
                </div>
            </div>
        </article>

        <div class="mt-6 text-center print:hidden">
            <div class="hidden flex-wrap items-center justify-center gap-x-5 gap-y-2 js:flex">
                <a id="save-ticket" class="print-action" hidden download>
                    <x-icon name="download" class="size-5" /> Save as image
                </a>
                <button type="button" class="print-link cursor-pointer" data-print-ticket>
                    <x-icon name="printer" class="size-5" /> Print / Save PDF
                </button>
                @if ($status === 'Active')
                    <button type="button" class="print-link cursor-pointer" data-copy="{{ $ticket->displayCode() }}" data-copied="Ticket code copied.">
                        <x-icon name="copy" class="size-4" /> Copy code
                    </button>
                    <span id="copy-status" class="w-full text-sm text-muted empty:hidden" role="status"></span>
                @endif
            </div>
            <div id="image-help" class="mt-3 text-sm text-muted" hidden>
                <details class="mt-2">
                    <summary class="cursor-pointer py-2 font-bold text-accent">Show image</summary>
                    <p>On a phone, press and hold the image to save it.</p>
                    <img class="mt-3 w-full rounded-2xl" alt="Saveable copy of the {{ strtolower($title) }} above">
                </details>
            </div>
            @if ($owner)
                <a href="{{ route('lab-prints.desk', ['filter' => 'paid']) }}" class="print-link mt-2"><x-icon name="forward" class="size-4 rotate-180" /> Back to dashboard</a>
            @else
                <a href="{{ route('lab-prints.create') }}" class="print-link mt-2">Book another print <x-icon name="forward" class="size-4" /></a>
            @endif
        </div>
    </div>
</x-print-layout>
