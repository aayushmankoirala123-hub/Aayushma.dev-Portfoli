{{-- The static HTML never contains a password, a student record or the encrypted file. --}}
<details id="print-lab-original" class="mb-5 min-w-0 rounded-3xl border border-rule bg-card p-5 sm:p-6 print:hidden"
    @unless (config('portfolio.static')) data-source="{{ route('lab-prints.records', absolute: false) }}" @endunless>
    <summary class="cursor-pointer text-lg font-bold text-accent">PRINT-LAB · Original table <span class="ml-2 text-sm text-muted">Read only</span></summary>
    <p class="mt-2 text-sm leading-relaxed text-muted">A saved copy of your original table. These rows stay separate from bookings and payment totals. It locks when you leave the tab or after five minutes.</p>
    <form id="lab-unlock" method="dialog" class="mt-4 flex flex-wrap items-end gap-3" autocomplete="off">
        <label class="grid min-w-0 grow gap-2 text-sm font-bold">Database password
            <input id="lab-password" type="password" class="print-input" required autocomplete="off" spellcheck="false">
        </label>
        <button type="submit" class="print-action disabled:opacity-60" disabled>Unlock table</button>
    </form>
    <p id="lab-error" class="print-error empty:hidden" role="alert"></p>
    <div id="lab-results" hidden>
        <div class="mt-4 flex flex-wrap items-end gap-3">
            <label class="grid min-w-0 grow gap-2 text-sm font-bold">Search all columns
                <input id="lab-search" type="search" class="print-input" autocomplete="off" spellcheck="false" placeholder="Name or roll number">
            </label>
            <button id="lab-lock" type="button" class="print-link cursor-pointer px-3">Lock table</button>
        </div>
        <div class="my-3 flex flex-wrap justify-between gap-2 text-sm text-muted">
            <span id="lab-count" role="status"></span>
            <span id="lab-saved"></span>
        </div>
        <div class="max-h-[55svh] overflow-auto rounded-xl border border-rule" tabindex="0" role="region" aria-label="PRINT-LAB table">
            <table class="w-full text-left text-sm whitespace-nowrap [&_td]:px-4 [&_td]:py-3 [&_th]:p-4">
                <thead class="sticky top-0 bg-wash"><tr id="lab-head"></tr></thead>
                <tbody id="lab-rows" class="divide-y divide-rule [&_tr:hover]:bg-wash"></tbody>
            </table>
        </div>
        <p class="mt-2 text-sm text-muted">A dash means the original cell was blank. Scroll across to see all columns on smaller screens.</p>
    </div>
</details>
