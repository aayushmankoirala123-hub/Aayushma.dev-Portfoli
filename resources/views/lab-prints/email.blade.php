{{-- GitHub Pages has no PHP session. Only the student can send the prepared message. --}}
@php
    $email = config('portfolio.email');
    $days = config('lab_prints.valid_days');
    $title = 'Lab print request';
@endphp

<x-print-layout :title="$title">
    <div id="request-start" class="mx-auto grid w-full max-w-5xl grid-cols-1 items-center gap-8 md:grid-cols-2 md:gap-12 lg:gap-20">
        @include('lab-prints.partials.intro')

        <div class="relative mx-auto w-full max-w-lg">
            <div class="tape absolute -top-3 left-1/2 h-7 w-28 -translate-x-1/2 -rotate-3" aria-hidden="true"></div>

            {{-- Reveal the form only after its submit handler is ready. Never put student data in a page URL. --}}
            <form id="print-request" method="dialog" class="print-panel pt-8 sm:p-9" hidden>
                <h2 class="text-[1.7rem] font-extrabold tracking-[-.045em]">Create a ticket</h2>
                <p class="mt-1 text-sm text-muted">One ticket per order · Pay at pickup</p>

                @include('lab-prints.partials.fields')

                <button type="submit" class="print-action mt-7 w-full">
                    <x-icon name="ticket" class="size-5 -rotate-12" /> Create my ticket
                </button>
                <p class="mt-3 text-center text-sm text-muted">Save it as an image or PDF on the next screen.</p>
            </form>

            <div id="request-fallback" class="print-panel">
                <h2 class="text-2xl font-bold tracking-tight">Request a print by email</h2>
                <p class="mt-3 text-muted">Send me your name, report title and number of copies. Show my reply in class to get your discount.</p>
                <a href="mailto:{{ $email }}?subject=Lab%20print%20request" class="print-action mt-5">
                    <x-icon name="mail" class="size-5" /> Write an email
                </a>
                <p class="mt-3 text-sm wrap-anywhere text-muted">{{ $email }}</p>
            </div>
        </div>
    </div>

    <div id="request-review" class="mx-auto grid w-full max-w-5xl grid-cols-1 items-center gap-6 md:grid-cols-2 md:gap-x-12 lg:gap-x-20 print:block" hidden>
        <div class="max-md:text-center md:self-end print:hidden">
            <p class="-rotate-2 font-pen text-3xl leading-none font-bold text-accent">For pickup in class</p>
            <h2 id="review-heading" tabindex="-1" class="mt-3 text-section leading-tight font-bold tracking-[-.06em] focus-visible:outline-none!">
                Your print <span class="text-accent">ticket.</span>
            </h2>
            <p class="mt-3 max-w-md text-pretty text-muted max-md:mx-auto sm:text-lg">
                Save this ticket and show it to me in class. I’ll confirm your order and apply the discount at pickup.
            </p>
        </div>

        <div class="mx-auto w-full min-w-0 max-w-lg md:col-start-2 md:row-span-2 md:row-start-1">
            @include('lab-prints.partials.ticket', [
                'ticket' => null,
                'paid' => false,
                'discount' => config('lab_prints.discount_percent'),
                'status' => 'Requires confirmation',
                'date' => 'Valid for '.$days.' days after confirmation',
            ])
            <div class="mt-5 text-center print:hidden">
                @include('lab-prints.partials.save', ['ticket' => null])
                <p id="image-error" class="mt-3 text-sm text-muted" role="status" hidden>Image unavailable. Use Print / Save PDF or take a screenshot.</p>
            </div>
        </div>

        <div class="min-w-0 border-t border-rule pt-5 max-md:text-center md:self-start print:hidden">
            <h3 class="text-lg font-bold tracking-tight">Want to order ahead?</h3>
            <p class="mt-1 max-w-md text-sm leading-relaxed text-pretty text-muted max-md:mx-auto">
                Send the prepared email and wait for my reply. Creating a ticket doesn’t send a message.
            </p>
            <div class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-1 max-md:justify-center">
                <a id="request-email" data-email="{{ $email }}" class="print-action">
                    <x-icon name="mail" class="size-5" /> Open email app
                </a>
                <button type="button" class="print-link cursor-pointer" data-copy="" data-copied="Request copied. Paste it into your message.">
                    <x-icon name="copy" class="size-4" /> Copy request
                </button>
            </div>
            <p id="copy-status" role="status" class="mt-2 text-sm font-semibold wrap-anywhere whitespace-pre-line empty:hidden"></p>
            <p class="mt-3 text-sm wrap-anywhere text-muted">Send to <a href="mailto:{{ $email }}" class="font-bold text-accent hover:underline">{{ $email }}</a></p>
            <p class="mt-5 text-xs text-muted">Save your ticket before closing this tab. Clear it on shared devices.</p>
            <div class="mt-1 flex flex-wrap gap-x-6 max-md:justify-center">
                <button type="button" id="edit-request" class="print-link cursor-pointer">Edit details</button>
                <button type="button" id="new-request" class="print-link cursor-pointer text-muted">Clear &amp; start over</button>
            </div>
        </div>
    </div>
</x-print-layout>
