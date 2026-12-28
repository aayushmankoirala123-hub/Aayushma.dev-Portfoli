<x-print-layout title="Print dashboard" :owner="true">
    <div class="w-full min-w-0">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="print-title">Print dashboard<span class="text-accent">.</span></h1>
                <p class="mt-1.5 text-sm text-muted">{{ now('Asia/Kathmandu')->format('l, j M Y') }} · Nepal time</p>
            </div>
            <div class="flex flex-wrap items-center gap-x-5 gap-y-1 text-sm">
                <a href="{{ route('lab-prints.create') }}" class="print-link">Booking page <x-icon name="external" class="size-4" /></a>
                {{-- The owner runs Laravel locally. Classmates need the public URL. --}}
                <button type="button" class="hidden min-h-11 cursor-pointer items-center gap-2 rounded-full border border-outline bg-card px-4 font-bold hover:border-accent hover:text-accent js:inline-flex"
                    data-copy="{{ rtrim(config('portfolio.url'), '/').route('lab-prints.create', absolute: false) }}/" data-copied="Booking link copied. Share it with your class.">
                    <x-icon name="copy" class="size-4" /> Copy booking link
                </button>
            </div>
        </div>
        <p id="copy-status" role="status" class="mt-2 text-sm wrap-anywhere text-accent empty:hidden sm:text-right"></p>

        @if (session('success'))
            <div role="status" class="mt-5 flex flex-wrap items-center justify-between gap-x-4 rounded-xl bg-emerald-500/10 px-4 py-3 font-semibold wrap-anywhere text-emerald-800 dark:text-emerald-300">
                {{ session('success') }}
                @if (session('receipt_id'))
                    <a href="{{ route('lab-prints.receipt', session('receipt_id')) }}" class="font-bold underline underline-offset-4">View receipt</a>
                @endif
            </div>
        @endif
        @error('booking') <p class="print-error" role="alert">{{ $message }}</p> @enderror

        {{-- These totals cover the whole desk, even when the booking list is filtered. --}}
        <dl class="my-6 grid grid-cols-2 gap-px overflow-hidden rounded-2xl border border-rule bg-rule sm:my-8 lg:grid-cols-4">
            @foreach (['Active bookings' => $summary['active'], 'Copies to print' => $summary['copies'], 'Paid today' => $summary['paid'], 'Collected today' => 'Rs. '.$summary['collected']] as $label => $value)
                <div class="min-w-0 bg-card p-4 last:bg-button last:text-white sm:p-6">
                    <dt class="text-sm font-medium opacity-85">{{ $label }}</dt>
                    <dd class="mt-1 text-xl font-extrabold tracking-tight wrap-anywhere tabular-nums sm:text-3xl">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>

        @include('lab-prints.partials.print-lab')

        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[1fr_2fr] lg:gap-8">
            <div class="min-w-0 space-y-5">
                @include('lab-prints.partials.pickup')
                @include('lab-prints.partials.import')
            </div>

            <section id="bookings" aria-labelledby="bookings-title" class="min-w-0 rounded-3xl border border-rule bg-card p-4 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-2xl font-bold tracking-tight" id="bookings-title">
                        Bookings <span class="ml-1 rounded-full bg-wash px-2.5 py-1 align-middle text-sm text-accent">{{ $tickets->total() }}</span>
                    </h2>
                    <form method="GET" action="{{ route('lab-prints.desk') }}#bookings" role="search" class="flex min-w-0 grow items-center gap-2 sm:max-w-80">
                        <input type="hidden" name="filter" value="{{ $filter }}">
                        <label for="search" class="sr-only">Search by name or report</label>
                        <input id="search" class="print-input min-h-11" type="search" name="q" maxlength="100" placeholder="Name or report" value="{{ $search }}">
                        <button class="grid size-11 shrink-0 cursor-pointer place-items-center rounded-xl bg-ink text-paper hover:bg-button hover:text-white" aria-label="Search bookings">
                            <x-icon name="search" class="size-5" />
                        </button>
                    </form>
                </div>

                <nav class="mt-4 flex flex-wrap gap-x-4 border-b border-rule text-sm font-bold sm:gap-x-7" aria-label="Booking status">
                    @foreach ($filters as $key => $label)
                        <a href="{{ route('lab-prints.desk', ['filter' => $key, 'q' => $search === '' ? null : $search]) }}#bookings"
                            @if ($key === $filter) aria-current="page" @endif
                            class="inline-flex min-h-11 items-center border-b-2 border-transparent text-muted hover:text-accent aria-[current]:border-accent aria-[current]:text-accent">
                            {{ $label }}
                        </a>
                    @endforeach
                </nav>
                @if ($search !== '')
                    <div class="flex items-center justify-between gap-3 text-sm text-muted">
                        <span class="wrap-anywhere">Results for “{{ $search }}”</span>
                        <a href="{{ route('lab-prints.desk', ['filter' => $filter]) }}#bookings" class="print-link shrink-0">Clear search</a>
                    </div>
                @endif

                <ul class="divide-y divide-rule">
                    @forelse ($tickets as $ticket)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-4">
                            <div class="min-w-0 flex-1 basis-44 wrap-anywhere">
                                <h3 class="font-bold">{{ $ticket->report }}</h3>
                                <p class="mt-1 text-sm">{{ $ticket->name }} · {{ $ticket->copies }} {{ $ticket->copies === 1 ? 'copy' : 'copies' }}</p>
                                <p class="mt-1 text-xs text-muted">
                                    @if ($filter === 'paid')
                                        Paid {{ $ticket->redeemed_at->setTimezone('Asia/Kathmandu')->format('j M Y, g:i A') }}
                                    @elseif ($filter === 'expired')
                                        Expired {{ $ticket->expires_at->setTimezone('Asia/Kathmandu')->format('j M Y, g:i A') }}
                                    @else
                                        Booked {{ $ticket->created_at->setTimezone('Asia/Kathmandu')->format('j M, g:i A') }}
                                    @endif
                                </p>
                            </div>
                            @if ($filter === 'paid')
                                <div class="flex flex-wrap items-center gap-x-4 font-bold tabular-nums">
                                    Rs. {{ $ticket->totals($ticket->price_rupees)['due'] }}
                                    <a href="{{ route('lab-prints.receipt', $ticket) }}" class="print-link">Receipt <x-icon name="forward" class="size-4" /></a>
                                </div>
                            @elseif ($filter !== 'expired')
                                <form method="POST" action="{{ route($ticket->ready_at ? 'lab-prints.undo-ready' : 'lab-prints.ready', $ticket) }}" class="flex items-center gap-3">
                                    @csrf
                                    @if ($ticket->ready_at)
                                        @method('DELETE')
                                        <span class="inline-flex items-center gap-1 text-sm font-bold text-emerald-800 dark:text-emerald-300">
                                            <x-icon name="check" class="size-4" /> Ready
                                        </span>
                                        <button class="print-link cursor-pointer">Undo</button>
                                    @else
                                        <button class="min-h-11 cursor-pointer rounded-xl bg-wash px-4 text-sm font-bold text-accent hover:underline">Mark ready</button>
                                    @endif
                                </form>
                            @endif
                        </li>
                    @empty
                        <li class="py-10 text-center text-muted">
                            <x-icon name="printer" class="mx-auto mb-3 size-8 text-accent" />
                            {{ $search !== '' ? 'No matching bookings in this list.' : 'No '.strtolower($filters[$filter]).' bookings.' }}
                        </li>
                    @endforelse
                </ul>

                @if ($tickets->hasPages())
                    <nav class="flex items-center justify-between border-t border-rule pt-2 text-sm" aria-label="Booking pages">
                        @if ($tickets->previousPageUrl())
                            <a href="{{ $tickets->previousPageUrl() }}" class="print-link">Newer</a>
                        @endif
                        <span>Page {{ $tickets->currentPage() }} of {{ $tickets->lastPage() }}</span>
                        @if ($tickets->nextPageUrl())
                            <a href="{{ $tickets->nextPageUrl() }}" class="print-link">Older</a>
                        @endif
                    </nav>
                @endif
            </section>
        </div>
    </div>
</x-print-layout>
