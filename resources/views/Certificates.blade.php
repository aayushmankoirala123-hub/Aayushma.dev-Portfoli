{{-- Add photos to public/images/certificates. A file named Laravel-Basics.png is captioned Laravel Basics. --}}
@php
    $photos = \App\Certificates::photos();
@endphp

<x-layout>
    <section class="site-container min-h-[58svh] py-12 md:py-20" aria-labelledby="certificates-title">
        <div class="flex flex-wrap items-center justify-between gap-6">
            <div>
                <p class="w-fit -rotate-2 font-pen text-3xl font-bold text-accent">Learning along the way</p>
                <h1 id="certificates-title" class="mt-3 text-section leading-tight font-bold tracking-[-.065em]">Certificates<span class="text-accent">.</span></h1>
            </div>
            <x-certificate-count :count="count($photos)" />
        </div>

        @if ($photos)
            <ul class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($photos as $photo)
                    @php
                        $file = rawurlencode($photo['filename']);
                        $url = config('portfolio.static') ? './photos/'.$file : asset('images/certificates/'.$file);
                    @endphp
                    <li>
                        <a class="group block rounded-3xl border border-rule bg-card p-4 hover:border-accent" href="{{ $url }}">
                            <img class="aspect-[4/3] h-auto w-full rounded-xl bg-wash/50 object-contain" src="{{ $url }}"
                                alt="{{ $photo['title'] }} certificate" width="{{ $photo['width'] }}" height="{{ $photo['height'] }}"
                                @if ($loop->index > 2) loading="lazy" @endif decoding="async">
                            <span class="flex items-center justify-between gap-3 px-1 pt-4 pb-1 text-lg font-bold wrap-anywhere group-hover:text-accent">
                                {{ $photo['title'] }} <x-icon name="forward" class="size-5 -rotate-45" />
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @else
            <div class="mt-10 rounded-3xl border border-rule bg-card px-6 py-10 sm:p-12">
                <h2 class="text-2xl font-bold tracking-tight">No certificates published yet.</h2>
                <p class="mt-3 text-muted">You can see what I’ve been learning in my projects.</p>
                <a class="print-link mt-4" href="{{ route('project') }}">Explore projects <x-icon name="forward" class="size-5" /></a>
            </div>
        @endif
    </section>
</x-layout>
