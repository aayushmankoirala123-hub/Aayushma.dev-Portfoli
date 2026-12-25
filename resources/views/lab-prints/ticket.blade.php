@php
    $owner = $owner ?? false;
    $paid = $ticket->redeemed_at !== null;
    $date = $ticket->redeemed_at ?? $ticket->expires_at;
    $dateLabel = $paid ? 'Redeemed' : ($status === 'Active' ? 'Valid until' : 'Expired');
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

        @include('lab-prints.partials.ticket', [
            'discount' => $ticket->discount_percent,
            'status' => $status.' · Single use',
            'date' => $dateLabel.' '.$date->setTimezone('Asia/Kathmandu')->format('j M Y, g:i A').' Nepal time',
        ])

        <div class="mt-6 text-center print:hidden">
            @include('lab-prints.partials.save')
            @if ($owner)
                <a href="{{ route('lab-prints.desk', ['filter' => 'paid']) }}" class="print-link mt-2"><x-icon name="forward" class="size-4 rotate-180" /> Back to dashboard</a>
            @else
                <a href="{{ route('lab-prints.create') }}" class="print-link mt-2">Book another print <x-icon name="forward" class="size-4" /></a>
            @endif
        </div>
    </div>
</x-print-layout>
