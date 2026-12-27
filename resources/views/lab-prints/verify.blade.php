<x-print-layout title="Confirm pickup" :owner="true">
    <div class="print-panel mx-auto min-w-0 max-w-lg">
        <p class="mb-3 inline-flex items-center gap-1.5 text-sm font-bold text-accent">
            <x-icon name="check" class="size-5" /> Active ticket · {{ $ticket->displayCode() }}
        </p>
        <h1 class="print-title">Confirm pickup</h1>
        <p class="mt-5 text-lg font-bold wrap-anywhere">{{ $ticket->report }}</p>
        <p class="mb-5 wrap-anywhere text-muted">{{ $ticket->name }} · {{ $ticket->copies }} {{ $ticket->copies === 1 ? 'copy' : 'copies' }}</p>

        <x-print-totals :totals="$totals" :discount="$ticket->discount_percent" />

        <p class="mt-5 text-sm text-muted">Collect payment in person, then mark this ticket as used. This action is final.</p>
        <form method="POST" action="{{ route('lab-prints.redeem') }}" class="mt-5">
            @csrf
            <input type="hidden" name="code" value="{{ $ticket->code }}">
            <input type="hidden" name="ticket_name" value="{{ $ticket->name }}">
            <input type="hidden" name="price" value="{{ $price }}">
            <button class="print-action w-full"><x-icon name="check" class="size-5" /> Mark paid &amp; redeem</button>
        </form>
        <div class="mt-2 text-center">
            <a class="print-link" href="{{ route('lab-prints.desk') }}">Cancel and return to desk</a>
        </div>
    </div>
</x-print-layout>
