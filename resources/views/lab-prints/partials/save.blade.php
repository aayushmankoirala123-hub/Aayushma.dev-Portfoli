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
        <div id="ticket-share" class="w-full">
            <button type="button" id="whatsapp-ticket" class="print-link cursor-pointer" aria-describedby="share-privacy">
                <x-icon name="whatsapp" class="size-5" /> Share via WhatsApp
            </button>
            <p id="share-privacy" class="mx-auto max-w-sm text-sm text-muted">
                Optional. Opens WhatsApp with your name and ticket code. Choose a trusted chat and review before sending.
            </p>
        </div>
        <span id="copy-status" class="w-full text-sm text-muted empty:hidden" role="status"></span>
    @endif
</div>
<div id="image-help" class="mt-3 text-sm text-muted" hidden>
    <details class="mt-2">
        <summary class="cursor-pointer py-2 font-bold text-accent">Show image</summary>
        <p>On a phone, press and hold the image to save it.</p>
        <img class="mt-3 w-full rounded-2xl" alt="Saveable copy of the {{ strtolower($title) }} above">
    </details>
</div>
