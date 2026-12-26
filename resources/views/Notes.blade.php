@php
    $notes = \App\Notes::all();
    $subjects = collect($notes)->pluck('subject')->unique()->sort();
@endphp

<x-layout>
    <section id="notes" class="site-container py-12 md:py-16" aria-labelledby="notes-title">
        <div class="grid items-center gap-8 lg:grid-cols-[.9fr_1.1fr] lg:gap-16">
            <div>
                <p class="w-fit -rotate-2 font-pen text-3xl font-bold text-accent">For my classmates</p>
                <h1 id="notes-title" class="mt-4 text-section leading-tight font-bold tracking-[-.065em]">Class notes<span class="text-accent">.</span></h1>
                <p class="mt-4 max-w-md leading-relaxed text-pretty text-muted sm:text-lg">
                    Download my notes for free. Save a favorite in this browser or bring a print ticket to class.
                </p>
            </div>

            <aside id="daily-quiz" hidden class="relative rounded-3xl border border-rule bg-wash p-6 sm:p-8">
                <span aria-hidden="true" class="tape absolute -top-3 left-[42%] h-6 w-24 -rotate-6"></span>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-pen text-2xl font-bold text-accent">Today’s quick quiz</h2>
                    <time id="quiz-date" class="text-sm font-semibold text-muted"></time>
                </div>
                <p id="quiz-question" class="mt-3 text-xl font-bold tracking-tight"></p>
                <div id="quiz-choices" class="mt-4 flex flex-wrap gap-2"></div>
                <p id="quiz-explanation" role="status" class="mt-4 text-sm leading-relaxed empty:hidden"></p>
            </aside>
        </div>

        <div class="mt-10 border-t border-rule pt-8">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <h2 class="text-2xl font-bold tracking-tight">Latest notes</h2>
                @if ($notes)
                    <div id="note-tools" hidden class="flex w-full flex-wrap gap-2 lg:w-auto">
                        <input type="search" id="note-search" class="print-input min-w-0 flex-1 sm:min-w-52" aria-label="Search notes" placeholder="Search notes">
                        <select id="note-subject" aria-label="Subject" class="print-input max-w-full cursor-pointer sm:w-auto!">
                            <option value="">All subjects</option>
                            @foreach ($subjects as $subject)
                                <option value="{{ $subject }}">{{ $subject }}</option>
                            @endforeach
                        </select>
                        <button id="saved-notes" type="button" aria-pressed="false" class="min-h-11 cursor-pointer rounded-xl border border-rule px-4 font-semibold aria-pressed:bg-button aria-pressed:text-white">Saved</button>
                    </div>
                @endif
            </div>
            <p id="note-status" role="status" class="mt-3 text-sm text-muted empty:hidden"></p>

            @if ($notes)
                <ul class="mt-5 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($notes as $note)
                        @php
                            $file = implode('/', array_map('rawurlencode', explode('/', $note['file'])));
                            $url = config('portfolio.static') ? './files/'.$file : asset('files/notes/'.$file);
                            $ticket = config('portfolio.static') ? '../lab-prints/' : route('lab-prints.create');
                        @endphp
                        <li data-note="{{ $file }}" data-subject="{{ $note['subject'] }}" class="flex min-w-0 flex-col rounded-3xl border border-rule bg-card p-5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="rounded-lg bg-wash px-3 py-1.5 text-sm font-bold wrap-anywhere text-accent">{{ $note['subject'] }}</span>
                                <button type="button" hidden data-save-note aria-pressed="false"
                                    class="min-h-11 cursor-pointer rounded-lg px-2 text-sm font-bold text-muted hover:text-accent aria-pressed:text-accent">Save</button>
                            </div>
                            <h3 class="mt-3 text-xl font-bold tracking-tight wrap-anywhere">
                                <a href="{{ $url }}" class="hover:text-accent hover:underline">{{ $note['title'] }}</a>
                            </h3>
                            <p class="mt-2 mb-6 text-sm text-muted">{{ $note['type'] }} · {{ $note['size'] }}</p>
                            <div class="mt-auto flex flex-wrap items-center gap-x-4 gap-y-2">
                                <a class="print-action px-4! text-sm!" href="{{ $url }}" download="{{ basename($note['file']) }}">
                                    <x-icon name="download" class="size-5" /> Download
                                </a>
                                <a href="{{ $ticket }}?note={{ rawurlencode($note['title']) }}" class="print-link">
                                    <x-icon name="printer" class="size-4" /> Print this note
                                </a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="mt-4 text-muted">No notes uploaded yet. Try the daily question or request a topic.</p>
                <a class="print-link mt-3" href="{{ route('contact') }}">Request a topic <x-icon name="forward" class="size-4" /></a>
            @endif
        </div>
    </section>
</x-layout>
