{{-- These sections also appear on their own routes. Keep the site layout here so it renders only once. --}}
<x-layout>
    @include('intro')

    <section id="projects" aria-labelledby="projects-title" class="site-container py-12 md:py-20">
        <div class="mb-7 flex flex-wrap items-center justify-between gap-x-6 gap-y-1 md:mb-9">
            <h2 id="projects-title" class="text-section leading-tight font-bold tracking-[-.065em]">
                Featured project<span class="text-accent">.</span>
            </h2>
            <a href="{{ route('project') }}" class="print-link sm:text-base">
                All projects <x-icon name="forward" class="size-5" />
            </a>
        </div>
        <x-portfolio-project :home="true" />
    </section>

    <x-skills-section :home="true" />
    <x-about-section :home="true" />
    <x-contact-section :home="true" />
</x-layout>
