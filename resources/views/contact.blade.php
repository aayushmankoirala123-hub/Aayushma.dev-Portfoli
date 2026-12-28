<x-layout>
    <x-contact-section />
    {{-- Each link opens an editable draft. No contact details are submitted to a server. --}}
    @php
        $topics = [
            ['title' => 'A website or app', 'prompt' => 'What should people be able to do? Include a deadline if you have one.', 'draft' => 'I’m planning a website for… The main thing visitors need to do is… My ideal launch date is…'],
            ['title' => 'An internship or role', 'prompt' => 'Share the team, the role and how you prefer to work together.', 'draft' => 'Our team is looking for… We work with… Here is a link to the role…'],
            ['title' => 'A collaboration', 'prompt' => 'Send a project link and tell me which part you’d like to build together.', 'draft' => 'I’m working on… Here’s what I have so far… I’d love your help with…'],
        ];
    @endphp
    <section class="bg-[var(--footer)] text-white" aria-labelledby="drafts-heading">
        <div class="site-container border-b border-white/15 py-12 md:py-16">
            <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-2">
                <h2 id="drafts-heading" class="text-3xl font-bold tracking-[-.045em] sm:text-4xl">What are you working on?</h2>
                <p class="text-sm text-[#b9c5dc]">Choose a draft and edit it in your email app.</p>
            </div>
            <div class="mt-7 grid gap-5 md:grid-cols-3">
                @foreach ($topics as $topic)
                    <a class="group flex flex-col gap-3 rounded-3xl border border-white/15 bg-white/5 p-6 transition-colors hover:border-marker hover:bg-white/10"
                        href="mailto:{{ config('portfolio.email') }}?subject={{ rawurlencode($topic['title']) }}&amp;body={{ rawurlencode('Hi Aayushman, '.$topic['draft']) }}">
                        <h3 class="text-xl font-bold tracking-tight">{{ $topic['title'] }}</h3>
                        <p class="grow leading-relaxed text-[#b9c5dc]">{{ $topic['prompt'] }}</p>
                        <span class="mt-2 flex items-center gap-2 text-sm font-bold text-marker">Start an email <x-icon name="forward" class="size-4 transition-transform motion-safe:group-hover:translate-x-1" /></span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
</x-layout>
