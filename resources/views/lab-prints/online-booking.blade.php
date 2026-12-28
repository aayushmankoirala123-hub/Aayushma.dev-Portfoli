{{-- Online bookings use the print API. The separate in-person build keeps tickets on the device. --}}
@php
    $online = config('portfolio.online_prints');
@endphp
<x-print-layout title="Book a lab report print">
    <section id="online-booking" class="mx-auto grid w-full max-w-5xl grid-cols-1 items-center gap-8 md:grid-cols-2 md:gap-12 lg:gap-20">
        @include('lab-prints.partials.intro')

        <div class="relative mx-auto w-full max-w-lg">
            <div class="tape absolute -top-3 left-1/2 h-7 w-28 -translate-x-1/2 -rotate-3" aria-hidden="true"></div>
            <form id="booking-form" method="dialog" class="print-panel pt-8 sm:p-9"
                @unless ($online) data-pickup-days="{{ config('lab_prints.valid_days') }}" data-offer="{{ config('lab_prints.discount_percent') }}" @endunless>
                <h2 class="text-[1.7rem] font-extrabold tracking-[-.045em]">{{ $online ? 'Book a print' : 'Create a ticket' }}</h2>
                <p class="mt-1 text-sm text-muted">Valid for {{ config('lab_prints.valid_days') }} days · Pay at pickup</p>
                @include('lab-prints.partials.fields')

                <p class="mt-5 text-sm leading-relaxed text-muted">
                    @if ($online)
                        Your nickname, report title and copies go to Aayushman’s private print queue.
                    @else
                        This ticket stays on your device. Show it to me in class to place your order.
                    @endif
                </p>
                <button type="submit" class="print-action mt-5 w-full disabled:cursor-wait disabled:opacity-60" disabled>
                    <x-icon name="ticket" class="size-5 -rotate-12" /> <span>{{ $online ? 'Book & get my code' : 'Create my ticket' }}</span>
                </button>
                <p id="booking-error" role="alert" class="print-error empty:hidden"></p>
                <noscript><p class="print-error">Enable JavaScript to book a print.</p></noscript>
            </form>
            <div class="mt-4 text-center">
                <button type="button" class="print-link cursor-pointer" id="latest-ticket" hidden>View my latest ticket</button>
            </div>
        </div>
    </section>

    <section id="online-ticket" hidden class="mx-auto w-full min-w-0 max-w-lg">
        <div class="mb-5 text-center print:hidden">
            <h2 id="ticket-heading" tabindex="-1" class="print-title focus-visible:outline-none!">Booking received</h2>
            <p id="ticket-note" class="mt-2 text-pretty text-muted">Save the ticket and show your code at pickup.</p>
        </div>

        @include('lab-prints.partials.ticket', [
            'ticket' => null, 'paid' => false, 'title' => 'Lab print ticket',
            'discount' => config('lab_prints.discount_percent'), 'status' => '', 'date' => '',
        ])

        <div class="mt-5 text-center print:hidden">
            @include('lab-prints.partials.save', ['ticket' => null, 'title' => 'Lab print ticket'])
            @unless ($online)
                <button type="button" id="share-ticket" class="print-link mt-2 cursor-pointer">
                    <x-icon name="copy" class="size-4" /> Copy ticket details
                </button>
            @endunless
            <p id="ticket-message" class="mt-2 text-sm font-medium text-muted empty:hidden" role="status"></p>
            <div class="mt-3 flex flex-wrap justify-center gap-x-5 gap-y-1 border-t border-rule pt-3">
                <button id="refresh-ticket" class="print-link cursor-pointer" type="button" @unless ($online) hidden @endunless>{{ $online ? 'Check status' : '' }}</button>
                <button id="new-booking" class="print-link cursor-pointer" type="button">{{ $online ? 'Book another' : 'Create another' }}</button>
                <button id="forget-ticket" class="print-link cursor-pointer text-muted" type="button">Forget on this device</button>
            </div>
        </div>
    </section>
</x-print-layout>
