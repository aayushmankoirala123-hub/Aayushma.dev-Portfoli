<x-print-layout title="Confirm pickup" :owner="true">
    <div class="print-panel mx-auto min-w-0 max-w-lg">
        <p class="mb-3 inline-flex items-center gap-1.5 text-sm font-bold text-accent">
            <x-icon name="check" class="size-5" /> Active ticket · {{ $ticket->displayCode() }}
        </p>
        <h1 class="print-title">{{ $price === null ? 'Ticket matched' : 'Confirm pickup' }}</h1>
        <p class="mt-2 text-sm font-semibold text-accent">Name and code match · Unused · {{ $ticket->ready_at ? 'Ready for pickup' : 'In the queue' }}</p>
        <p class="mt-5 text-lg font-bold wrap-anywhere">{{ $ticket->report }}</p>
        <p class="mb-5 wrap-anywhere text-muted">{{ $ticket->name }} · {{ $ticket->copies }} {{ $ticket->copies === 1 ? 'copy' : 'copies' }}</p>

        @if ($price !== null)
            <x-print-totals :totals="$totals" :discount="$ticket->discount_percent" />
            <p class="mt-5 text-sm text-muted">Collect payment in person, then mark this ticket as used. This action is final.</p>
        @endif
        <form method="POST" action="{{ route($price === null ? 'lab-prints.verify' : 'lab-prints.redeem') }}" class="mt-5">
            @csrf
            <input type="hidden" name="code" value="{{ $ticket->code }}">
            <input type="hidden" name="name" value="{{ $ticket->name }}">
            @if ($price === null)
                <label for="price" class="print-label">Original total for all copies (NPR)</label>
                <input id="price" class="print-input" name="price" type="number" min="1" max="100000" inputmode="numeric" required>
                <button class="print-action mt-4 w-full">Preview discount</button>
            @else
                <input type="hidden" name="price" value="{{ $price }}">
                <button class="print-action w-full"><x-icon name="check" class="size-5" /> Mark paid &amp; redeem</button>
            @endif
        </form>
        <div class="mt-2 text-center">
            <a class="print-link" href="{{ route('lab-prints.desk') }}">Cancel and return to desk</a>
        </div>
    </div>
</x-print-layout>
