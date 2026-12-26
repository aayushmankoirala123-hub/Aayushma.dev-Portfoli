<details id="add-booking" class="mb-5 rounded-3xl border border-rule bg-card p-5 sm:p-7">
    <summary class="cursor-pointer text-lg font-bold text-accent">Add a ticket</summary>
    <form method="dialog" id="add-ticket" class="mt-4" autocomplete="off">
        <label for="paste-ticket" class="print-label">Paste a shared ticket or enter the details below</label>
        <textarea id="paste-ticket" rows="3" maxlength="500" class="print-input py-3" placeholder="Paste the student's message here"></textarea>
        <label for="manual-code" class="print-label mt-4">Ticket code</label>
        <input id="manual-code" name="code" class="print-input font-mono uppercase" required maxlength="20" placeholder="XXXX-XXXX-XXXX">
        @include('lab-prints.partials.fields')
        <p class="mt-4 text-sm text-muted">Check the original ticket and its expiry before adding it. This log can only catch repeat codes on this device.</p>
        <p id="import-error" class="print-error empty:hidden" role="alert"></p>
        <button class="print-action mt-4 w-full" type="submit">Add to queue</button>
    </form>
</details>
