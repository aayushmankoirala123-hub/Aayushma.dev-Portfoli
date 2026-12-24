@props(['totals', 'discount', 'paid' => false])

<dl class="space-y-2 rounded-2xl bg-wash p-5 text-sm font-medium tabular-nums sm:text-base">
    <div class="flex justify-between gap-2">
        <dt>Original total</dt>
        <dd>Rs. {{ $totals['original'] }}</dd>
    </div>
    <div class="flex justify-between gap-2 text-accent">
        <dt>{{ $discount }}% off</dt>
        <dd>− Rs. {{ $totals['savings'] }}</dd>
    </div>
    <div class="flex flex-wrap justify-between gap-2 border-t border-accent/20 pt-3 text-lg font-extrabold">
        <dt>{{ $paid ? 'Paid' : 'Amount due' }}</dt>
        <dd>Rs. {{ $totals['due'] }}</dd>
    </div>
</dl>
