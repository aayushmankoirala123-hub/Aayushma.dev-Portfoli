<x-print-layout title="Book a lab report print">
    <div class="mx-auto grid w-full max-w-5xl grid-cols-1 items-center gap-8 md:grid-cols-2 md:gap-12 lg:gap-20">
        <div class="relative max-md:text-center">
            <p class="-rotate-3 font-pen text-[1.85rem] leading-none font-bold text-accent sm:text-4xl">For my classmates</p>
            <h1 class="mt-4 text-[clamp(2.75rem,5.85vw,5.25rem)] leading-[1.02] font-[780] tracking-[-.065em]">
                Lab report
                <span class="relative inline-block text-accent md:block md:w-fit">prints.<svg aria-hidden="true" viewBox="0 0 230 16" preserveAspectRatio="none"
                    class="absolute -bottom-[.14em] left-0 h-[.17em] w-full fill-marker">
                    <path d="M2 8Q78 -6 225 5Q232 6 228 11Q125 4 4 15Q-2 15 2 8M51 15Q140 4 211 13L211 16Q149 11 51 16"/>
                </svg></span>
            </h1>
            <p class="mt-6 max-w-sm text-pretty text-muted max-md:mx-auto sm:text-lg">
                Show me your ticket in class for <strong class="font-extrabold whitespace-nowrap text-accent">{{ config('lab_prints.discount_percent') }}% off</strong>.
                I’ll confirm the price when you pick up your copies.
            </p>
            <div class="relative mt-3 max-md:hidden">
                <span class="dot-paper absolute inset-0" aria-hidden="true"></span>
                <x-print-illustration class="relative w-full max-w-[21.5rem]" />
            </div>
        </div>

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

                <div class="mt-6">
                    <label for="name" class="print-label">Name or nickname</label>
                    <input id="name" name="name" class="print-input" autocomplete="given-name" placeholder="e.g. Sam"
                        value="{{ is_string(old('name')) ? old('name') : '' }}" maxlength="40" required>
                    @error('name') <p class="print-error" role="alert">{{ $message }}</p> @enderror
                </div>
                <div class="mt-5">
                    <label for="report" class="print-label">Lab report title</label>
                    <input id="report" name="report" class="print-input" placeholder="e.g. Database lab 3"
                        value="{{ is_string(old('report')) ? old('report') : '' }}" maxlength="100" required>
                    @error('report') <p class="print-error" role="alert">{{ $message }}</p> @enderror
                </div>
                <div class="mt-5">
                    <label for="copies" class="print-label">Number of copies</label>
                    <select id="copies" name="copies" class="print-input cursor-pointer" required>
                        @for ($copies = 1; $copies <= config('lab_prints.max_copies'); $copies++)
                            <option value="{{ $copies }}" @selected(old('copies', 1) == $copies)>
                                {{ $copies }} {{ $copies === 1 ? 'copy' : 'copies' }}
                            </option>
                        @endfor
                    </select>
                    @error('copies') <p class="print-error" role="alert">{{ $message }}</p> @enderror
                </div>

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
