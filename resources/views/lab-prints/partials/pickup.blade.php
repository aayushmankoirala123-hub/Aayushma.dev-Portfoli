{{-- Confirm the price before collecting payment. --}}
<section class="rounded-3xl border border-accent/15 bg-wash p-5 sm:p-6" aria-labelledby="pickup-title">
    <h2 id="pickup-title" class="flex items-center gap-2.5 text-2xl font-bold tracking-tight">
        <x-icon name="ticket" class="size-6 -rotate-12 text-accent" /> Ticket pickup
    </h2>
    <p class="mt-2 text-sm leading-relaxed text-muted">Check the name and code against this Laravel database. A copied image can show the same details. Confirm who is collecting before payment.</p>

    <form method="POST" action="{{ route('lab-prints.verify') }}" class="mt-5">
        @csrf
        <label for="code" class="print-label">Ticket code</label>
        <input id="code" name="code" class="print-input font-mono uppercase" placeholder="XXXX-XXXX-XXXX"
            value="{{ is_string(old('code')) ? old('code') : '' }}" autocomplete="off" autocapitalize="characters" spellcheck="false" required>
        @error('code') <p class="print-error" role="alert">{{ $message }}</p> @enderror
        <label for="pickup-name" class="print-label mt-4">Name on the ticket</label>
        <input id="pickup-name" name="name" class="print-input" maxlength="40" autocomplete="off"
            value="{{ is_string(old('name')) ? old('name') : '' }}" required>
        @error('name') <p class="print-error" role="alert">{{ $message }}</p> @enderror

        <label for="price" class="print-label mt-4">Original total in NPR (optional for checking)</label>
        <input id="price" type="number" name="price" class="print-input" inputmode="numeric" min="1" max="100000"
            value="{{ is_numeric(old('price')) ? old('price') : '' }}" placeholder="Whole rupees">
        @error('price') <p class="print-error" role="alert">{{ $message }}</p> @enderror
        <button class="print-action mt-6 w-full">Check ticket <x-icon name="forward" class="size-5" /></button>
    </form>
</section>
