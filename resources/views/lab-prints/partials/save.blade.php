<div class="hidden flex-wrap items-center justify-center gap-x-5 gap-y-2 js:flex">
    <a id="save-ticket" class="print-action" hidden download>
        <x-icon name="download" class="size-5" /> Save as image
    </a>
    <button type="button" class="print-link cursor-pointer" data-print-ticket>
        <x-icon name="printer" class="size-5" /> Print / Save PDF
    </button>
    @if (config('portfolio.static') || ($ticket && $status === 'Active'))
        <button type="button" class="print-link cursor-pointer" data-copy="{{ $ticket?->displayCode() }}" data-copied="Ticket code copied.">
            <x-icon name="copy" class="size-4" /> Copy code
        </button>
        <span id="copy-status" class="w-full text-sm text-muted empty:hidden" role="status"></span>
    @endif
</div>
@if (config('portfolio.static') || ($ticket && $status === 'Active' && ! $owner))
    <details id="share-options" class="mx-auto mt-3 hidden max-w-md rounded-2xl border border-rule bg-card px-4 text-left js:block">
        <summary class="cursor-pointer py-3 font-bold text-emerald-800 dark:text-emerald-300">
            <x-icon name="whatsapp" class="mr-1 inline size-5 align-text-bottom" /> Share on WhatsApp (optional)
        </summary>
        <p class="text-sm leading-relaxed text-muted">Opening WhatsApp shares your code, name, report title and copy count with WhatsApp. If you already have my number, choose my chat. You can edit the message before you send it.</p>
        <p class="mt-2 text-sm font-semibold">Anyone with a copy could present your ticket. Keep it private.</p>
        <button type="button" id="choose-chat" class="print-link my-1 cursor-pointer">
            Choose a WhatsApp chat <x-icon name="external" class="size-4" />
        </button>
    </details>
@endif
<div id="image-help" class="mt-3 text-sm text-muted" hidden>
    <details class="mt-2">
        <summary class="cursor-pointer py-2 font-bold text-accent">Show image</summary>
        <p>On a phone, press and hold the image to save it.</p>
        <img class="mt-3 w-full rounded-2xl" alt="Saveable copy of the {{ strtolower($title) }} above">
    </details>
</div>
