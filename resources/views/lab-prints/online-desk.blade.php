@php
    $local = $local ?? ! config('portfolio.online_prints');
@endphp
<x-online-layout :local="$local">
    <div id="online-desk" class="min-w-0" @if ($local) data-pickup-log @endif>
        <div class="print-panel mx-auto max-w-md" id="desk-login">
            <div class="grid size-12 place-items-center rounded-2xl bg-wash text-accent">
                <x-icon name="printer" class="size-6" />
            </div>
            <h1 class="print-title mt-5">Print dashboard<span class="text-accent">.</span></h1>
            @if ($local)
                <p class="mt-3 text-muted">Sign in to manage pickups saved in this browser. Cloud sync is off.</p>
            @else
                <p class="mt-2 text-muted">Sign in to manage bookings and payments.</p>
            @endif
            <form id="owner-login" method="dialog" class="mt-6">
                <label class="print-label" for="owner-name">Username</label>
                <input id="owner-name" type="text" class="print-input" autocomplete="username" autocapitalize="none" spellcheck="false" required maxlength="64">
                <div class="mt-1 flex items-center justify-between">
                    <label class="text-sm font-bold" for="owner-key">Password</label>
                    <button hidden type="button" class="print-link min-h-11 cursor-pointer text-sm" data-show-password aria-controls="owner-key">Show password</button>
                </div>
                <input id="owner-key" type="password" autocapitalize="none" spellcheck="false" class="print-input" autocomplete="current-password" required maxlength="128">
                @if ($local)
                    <div id="previous-log" hidden>
                        <label for="previous-key" class="print-label mt-4">Previous pickup log passphrase</label>
                        <input id="previous-key" type="password" class="print-input" maxlength="128" autocomplete="off" disabled required>
                        <p class="mt-2 text-sm text-muted">Enter your old passphrase once to keep the tickets already on this device.</p>
                    </div>
                    <p class="mt-3 text-sm text-muted">Use the same browser each time. Clearing its site data erases this log.</p>
                @endif
                <button type="submit" class="print-action mt-5 w-full disabled:opacity-60" disabled>Sign in <x-icon name="forward" class="size-5" /></button>
            </form>
            <noscript><p class="print-error">Enable JavaScript to open the dashboard.</p></noscript>
        </div>
        <p id="desk-error" role="alert" class="print-error mx-auto mb-2 max-w-lg text-center empty:hidden"></p>

        <div id="desk-content" hidden>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="font-pen text-2xl font-bold text-accent">Class pickup</p>
                    <h1 class="print-title">Print dashboard<span class="text-accent">.</span></h1>
                </div>
                <button id="refresh-desk" class="print-link cursor-pointer" type="button"><x-icon name="rotate" class="size-5" /> Refresh</button>
            </div>
            <p id="desk-sync" class="mt-2 text-sm text-muted"></p>
            @if (! $local)
                <a class="print-link" href="../admin/pickups/">Open this device’s pickup log</a>
            @endif

            <dl class="my-6 grid grid-cols-2 gap-px overflow-hidden rounded-2xl border border-rule bg-rule lg:grid-cols-4">
                @foreach (['active' => 'Open orders', 'copies' => 'Copies to print', 'ready' => 'Ready for pickup', 'paisa' => 'Collected today'] as $key => $label)
                    <div class="min-w-0 bg-card p-4 last:bg-button last:text-white sm:p-6">
                        <dt class="text-sm font-medium opacity-85">{{ $label }}</dt>
                        <dd data-total="{{ $key }}" class="mt-2 text-xl font-extrabold tracking-tight wrap-anywhere tabular-nums sm:text-3xl">—</dd>
                    </div>
                @endforeach
            </dl>

            @unless ($local)
                @include('lab-prints.partials.print-lab')
                <details id="print-lab" class="mb-5 rounded-3xl border border-rule bg-card p-5 sm:p-6">
                    <summary class="cursor-pointer text-lg font-bold tracking-tight">PRINT-LAB · Cloud editor</summary>
                    <p class="mt-2 text-sm text-muted">For separately imported cloud records. Edits here leave the original table and print queue unchanged.</p>
                </details>
                <script type="module" src="../print-lab.js"></script>
            @endunless
            <section aria-labelledby="check-title" class="mb-5 rounded-3xl border border-rule bg-wash p-5 sm:p-6">
                <h2 class="text-xl font-bold tracking-tight" id="check-title">{{ $local ? 'Check this device’s log' : 'Check a ticket' }}</h2>
                <p class="mt-1 text-sm leading-relaxed text-muted" id="check-help">
                    {{ $local ? 'This log only checks tickets saved on this device. Use the cloud dashboard for online tickets.' : 'Enter both details or paste the WhatsApp ticket into the code field.' }}
                    A copied image can show the same details. Confirm who is collecting before payment.
                </p>
                <form id="check-ticket" method="dialog" class="mt-4 grid items-end gap-3 md:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto]">
                    <label class="grid min-w-0 gap-2 text-sm font-bold">Ticket code
                        <input id="check-code" class="print-input font-mono uppercase" aria-describedby="check-help" autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="20" placeholder="XXXX-XXXX-XXXX" required>
                    </label>
                    <label class="grid min-w-0 gap-2 text-sm font-bold">Name on the ticket
                        <input id="check-name" class="print-input" autocomplete="off" maxlength="40" required>
                    </label>
                    <button class="print-action" type="submit">Check ticket</button>
                </form>
                <p id="check-result" role="status" class="mt-3 text-sm font-bold wrap-anywhere empty:hidden"></p>
                <button type="button" id="review-pickup" class="print-link mt-2 cursor-pointer" hidden>Review payment <x-icon name="forward" class="size-4" /></button>
            </section>
            @if ($local)
                @include('lab-prints.partials.pickup-entry')
            @endif
            <div class="overflow-hidden rounded-3xl border border-rule bg-card p-4 sm:p-7">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-2xl font-bold tracking-tight">Bookings</h2>
                    <form method="dialog" id="find-order" class="flex min-w-0 flex-auto gap-2 sm:max-w-sm">
                        <input type="search" class="print-input min-w-0" id="desk-query" maxlength="100" autocomplete="off"
                            aria-label="Search by name, lab or ticket code" placeholder="Name, lab or ticket code">
                        <button class="grid size-12 shrink-0 cursor-pointer place-items-center rounded-xl bg-ink text-paper hover:bg-button hover:text-white" aria-label="Search bookings">
                            <x-icon name="search" class="size-5" />
                        </button>
                    </form>
                </div>
                <div class="mt-4 flex flex-wrap gap-x-4 border-b border-rule sm:gap-x-7" aria-label="Filter bookings" role="group">
                    @foreach (['active' => 'New', 'ready' => 'Ready', 'paid' => 'Paid', 'expired' => 'Expired', 'cancelled' => 'Cancelled'] as $key => $label)
                        <button type="button" data-filter="{{ $key }}" aria-pressed="{{ $key === 'active' ? 'true' : 'false' }}"
                            class="min-h-11 cursor-pointer border-b-2 border-transparent text-sm font-bold text-muted aria-pressed:border-accent aria-pressed:text-accent">{{ $label }}</button>
                    @endforeach
                </div>
                <p id="desk-feedback" class="mt-4 text-sm font-semibold wrap-anywhere text-accent empty:hidden" role="status"></p>
                <ul class="divide-y divide-rule" id="orders"></ul>
                <div id="order-pages" class="flex items-center justify-between border-t border-rule pt-3 text-sm font-bold" hidden>
                    <button type="button" class="print-link cursor-pointer disabled:opacity-40" id="previous-page">Previous</button>
                    <span id="page-number"></span>
                    <button type="button" class="print-link cursor-pointer disabled:opacity-40" id="next-page">Next</button>
                </div>
            </div>
            @if ($local)
                <details id="pickup-backups" class="mt-5 rounded-3xl border border-rule bg-card p-5 sm:p-7">
                    <summary class="cursor-pointer text-lg font-bold text-accent">Backup &amp; import</summary>
                    <p class="mt-3 max-w-prose text-sm leading-relaxed text-muted">
                        Your pickups stay in this browser. Save an encrypted file before clearing site data or switching phones.
                        Keep it private and use the same login to open it.
                    </p>
                    <div class="mt-4 flex flex-wrap items-center gap-3">
                        <button type="button" id="download-backup" class="print-action min-h-12 disabled:opacity-60">
                            <x-icon name="download" class="size-5" /> Save backup
                        </button>
                        <button type="button" id="import-backup" class="min-h-12 cursor-pointer rounded-xl border border-outline px-5 font-bold text-accent hover:border-accent disabled:opacity-60">
                            Import backup
                        </button>
                        <input id="backup-file" type="file" accept=".json,application/json" hidden aria-label="Encrypted pickup backup">
                    </div>
                    <p class="mt-3 text-sm text-muted">Import adds missing tickets only. Existing ticket codes and payments stay unchanged.</p>
                    <p id="backup-result" class="mt-3 text-sm font-bold text-accent empty:hidden" role="status"></p>
                    <p id="backup-error" class="print-error empty:hidden" role="alert"></p>
                </details>
            @endif
            <a href="{{ route('certificates') }}" class="mt-6 flex w-fit items-center gap-7 rounded-3xl border border-rule bg-card p-4 hover:border-accent">
                <x-certificate-count />
                <x-icon name="forward" class="size-5 text-muted" />
            </a>
        </div>

        <template id="order-row">
            <li class="grid gap-3 py-5 md:grid-cols-[1fr_auto] md:items-center md:gap-7">
                <div class="min-w-0 wrap-anywhere">
                    <h3 class="text-lg font-bold tracking-tight" data-report></h3>
                    <p data-student class="mt-1 font-medium"></p>
                    <p data-time class="mt-1.5 text-sm text-muted"></p>
                </div>
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
                    <button type="button" data-action="ready" class="min-h-11 cursor-pointer rounded-xl bg-wash px-4 text-sm font-bold text-accent">Mark ready</button>
                    <button type="button" data-action="undo" class="print-link cursor-pointer">Undo ready</button>
                    <button type="button" data-action="redeem" class="print-action min-h-11 px-5 py-2 text-sm">Pickup</button>
                    <button type="button" data-action="cancel" class="print-link cursor-pointer text-muted">Cancel</button>
                    <button type="button" data-action="receipt" class="print-link cursor-pointer">View payment</button>
                </div>
            </li>
        </template>

        <dialog id="desk-dialog" class="print-panel fixed inset-0 m-auto max-h-[92svh] w-[92%] max-w-md overscroll-contain text-ink backdrop:bg-[#08132d]/60">
            <form method="dialog" id="confirm-action">
                <div class="flex items-center justify-between gap-3">
                    <h2 id="action-title" class="text-2xl font-bold tracking-tight"></h2>
                    <button type="button" id="close-action" class="grid size-11 shrink-0 cursor-pointer place-items-center rounded-full bg-wash" aria-label="Close">
                        <x-icon name="close" class="size-5" />
                    </button>
                </div>
                <p id="action-order" role="status" class="mt-2 text-sm leading-relaxed wrap-anywhere text-muted"></p>
                <fieldset id="check-fields" class="mt-5">
                    <label class="print-label" for="pickup-code">Student’s ticket code</label>
                    <input id="pickup-code" class="print-input font-mono uppercase" placeholder="XXXX-XXXX-XXXX" required autocomplete="off" maxlength="20">
                    <label class="print-label mt-4" for="pickup-name">Name on the ticket</label>
                    <input id="pickup-name" class="print-input" required autocomplete="off" maxlength="40">
                </fieldset>
                <fieldset id="pickup-fields" class="mt-5" disabled hidden>
                    <label class="print-label" for="pickup-price">Original total for all copies (NPR)</label>
                    <input id="pickup-price" class="print-input" type="number" min="1" max="100000" required inputmode="numeric" placeholder="Whole rupees">
                </fieldset>
                <dl id="amounts" class="mt-4 space-y-2 rounded-2xl bg-wash p-4 text-sm tabular-nums" hidden>
                    <div class="flex justify-between"><dt>Original total</dt><dd id="original"></dd></div>
                    <div class="flex justify-between text-accent"><dt id="discount-label"></dt><dd id="saving"></dd></div>
                    <div class="flex justify-between border-t border-rule pt-2 text-base font-bold"><dt id="due-label"></dt><dd id="due"></dd></div>
                </dl>
                <p class="print-error empty:hidden" id="action-error" role="alert"></p>
                <button id="apply-action" class="print-action mt-5 w-full"></button>
            </form>
        </dialog>
    </div>
</x-online-layout>
