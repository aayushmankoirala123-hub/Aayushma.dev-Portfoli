{{-- The static request starts empty. JavaScript fills only the text fields on this device. --}}
<article id="pickup-ticket" data-kind="{{ $paid ? 'receipt' : 'ticket' }}" class="overflow-hidden rounded-3xl border border-rule bg-card shadow-print">
    <div class="flex flex-wrap items-center justify-between gap-2 bg-wash px-5 py-5 sm:px-8">
        <h2 class="flex items-center gap-2 text-lg font-extrabold tracking-tight">
            <x-icon name="ticket" class="size-6 -rotate-12 text-accent" /> <span data-ticket-title>{{ $title }}</span>
        </h2>
        <span data-discount class="-rotate-3 rounded-lg bg-marker px-3 py-1 font-bold text-[#151a27]">{{ $discount }}% off</span>
    </div>
    <div class="p-5 sm:px-8 sm:py-6">
        <dl class="grid grid-cols-[minmax(0,1fr)_auto] gap-4">
            <div>
                <dt class="text-sm text-muted">Name</dt>
                <dd data-name class="mt-1 font-bold wrap-anywhere">{{ $ticket?->name }}</dd>
            </div>
            <div class="text-right">
                <dt class="text-sm text-muted">Copies</dt>
                <dd data-copies class="mt-1 font-bold">{{ $ticket?->copies }}</dd>
            </div>
            <div class="col-span-2">
                <dt class="text-sm text-muted">Lab report</dt>
                <dd data-report class="mt-1 font-bold wrap-anywhere">{{ $ticket?->report }}</dd>
            </div>
        </dl>
        @if ($paid || config('portfolio.static'))
            <div data-payment class="mt-4" @if (! $paid) hidden @endif>
                <x-print-totals
                    :totals="$paid ? $ticket->totals($ticket->price_rupees) : ['original' => '', 'savings' => '', 'due' => '']"
                    :discount="$discount" :paid="true" />
            </div>
        @endif
    </div>

    {{-- Keep the code large enough to read from a phone screen at pickup. --}}
    <div class="relative mx-1 border-t-2 border-dashed border-outline text-center">
        <span class="absolute -top-4 -left-5 size-8 rounded-full border border-rule bg-paper" aria-hidden="true"></span>
        <span class="absolute -top-4 -right-5 size-8 rounded-full border border-rule bg-paper" aria-hidden="true"></span>
        <div class="px-3 py-6">
            <p data-status class="text-xs font-bold tracking-[.15em] text-muted uppercase">{{ $status }}</p>
            <p class="my-2 font-mono text-[clamp(1.12rem,6vw,1.88rem)] font-bold tracking-wide text-accent select-all" id="ticket-code">{{ $ticket?->displayCode() }}</p>
            <p data-date class="text-sm text-muted">{{ $date }}</p>
            <p class="mt-3 text-sm font-bold">Aayushman.dev</p>
        </div>
    </div>
</article>
