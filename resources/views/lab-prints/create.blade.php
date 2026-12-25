<x-print-layout title="Book a lab report print">
    <div class="mx-auto grid w-full max-w-5xl grid-cols-1 items-center gap-8 md:grid-cols-2 md:gap-12 lg:gap-20">
        @include('lab-prints.partials.intro')

        <div class="relative mx-auto w-full max-w-lg">
            <div class="tape absolute -top-3 left-1/2 h-7 w-28 -translate-x-1/2 -rotate-3" aria-hidden="true"></div>
            <form method="POST" action="{{ route('lab-prints.store') }}" class="print-panel pt-8 sm:p-9">
                @csrf
                {{-- A fresh ID for each form lets the server recognize a repeated submit. --}}
                <input type="hidden" name="request_id" value="{{ $requestId }}">
                <h2 class="text-[1.7rem] font-extrabold tracking-[-.045em]">Book a print</h2>
                <p class="mt-1 text-sm text-muted">One ticket per order. Valid for {{ config('lab_prints.valid_days') }} days.</p>
                @error('request_id')
                    <p class="print-error" role="alert">We’ve refreshed the form. Please submit it again.</p>
                @enderror

                @include('lab-prints.partials.fields')

                <button type="submit" class="print-action mt-7 w-full">
                    <x-icon name="ticket" class="size-5 -rotate-12" /> Get my ticket
                </button>
                <p class="mt-3 text-center text-sm text-muted">Pay in person at pickup.</p>
            </form>
            @if (session()->has('lab_print_id'))
                <div class="mt-3 text-center">
                    <a href="{{ route('lab-prints.ticket') }}" class="print-link">View my latest ticket <x-icon name="forward" class="size-4" /></a>
                </div>
            @endif
        </div>
    </div>
</x-print-layout>
