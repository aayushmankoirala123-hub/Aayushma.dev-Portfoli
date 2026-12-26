@props(['count' => null])

<div class="inline-flex items-center gap-4">
    <span class="grid size-16 shrink-0 place-items-center rounded-[1.3rem] bg-[#f9f5ff] text-[#9810fa] dark:bg-[#34234e] dark:text-[#cb94ff]">
        <x-icon name="certificate" class="h-6 w-5" />
    </span>
    <span class="grid gap-1 text-left">
        <span class="font-semibold text-[#697386] dark:text-muted">Certificates</span>
        <span data-certificate-count class="text-[2rem] leading-none font-extrabold tracking-tight text-[#101828] tabular-nums dark:text-ink">{{ $count ?? count(\App\Certificates::photos()) }}</span>
    </span>
</div>
