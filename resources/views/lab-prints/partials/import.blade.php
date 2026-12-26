{{-- The owner can enter a ticket in person or paste the details shared by a student. --}}
<details @if ($errors->walkIn->any()) open @endif class="rounded-3xl border border-rule bg-card p-5 sm:p-6">
    <summary class="cursor-pointer text-lg font-bold tracking-tight">Add an in-person ticket</summary>
    <p class="mt-2 text-sm leading-relaxed text-muted">Use this for a new ticket shown in class. For a booking already in the queue, go straight to Ticket pickup.</p>
    <form action="{{ route('lab-prints.import') }}" method="POST" class="mt-4">
        @csrf
        <input type="hidden" name="source" value="in-person">
        <label for="walk-in-code" class="print-label">Code on the student’s ticket</label>
        <input id="walk-in-code" name="walk_in_code" class="print-input font-mono uppercase" placeholder="XXXX-XXXX-XXXX"
            value="{{ is_string(old('walk_in_code')) ? old('walk_in_code') : '' }}" autocomplete="off" required>
        @error('code', 'walkIn') <p class="print-error" role="alert">{{ $message }}</p> @enderror
        @include('lab-prints.partials.fields', ['errorBag' => 'walkIn'])
        <button type="submit" class="print-action mt-4 w-full">
            <x-icon name="ticket" class="size-5" /> Add ticket
        </button>
    </form>
</details>

<details @if ($errors->import->any()) open @endif class="rounded-3xl border border-rule bg-card p-5 sm:p-6">
    <summary class="cursor-pointer text-lg font-bold tracking-tight">Import request</summary>
    <p class="mt-2 text-sm leading-relaxed text-muted">
        Check the original ticket before confirming {{ config('lab_prints.discount_percent') }}% off.
        Copied tickets keep their expiry. Older messages without an expiry get {{ config('lab_prints.valid_days') }} days from confirmation.
    </p>
    <form action="{{ route('lab-prints.import') }}" method="POST" class="mt-4">
        @csrf
        <label for="request-message" class="print-label">Paste the full ticket details</label>
        <textarea id="request-message" name="message" rows="5" required maxlength="500" spellcheck="false"
            autocomplete="off" class="print-input py-3 text-sm" placeholder="Ticket: XXXX-XXXX-XXXX&#10;Name: Sam&#10;Report: Database lab 3&#10;Copies: 2&#10;Expires: …">{{ is_string(old('message')) ? old('message') : '' }}</textarea>
        @if ($errors->import->any())
            <p class="print-error" role="alert">{{ $errors->import->first() }}</p>
        @endif
        <button type="submit" class="print-action mt-4 w-full">
            <x-icon name="check" class="size-5" /> Confirm booking
        </button>
    </form>
</details>
