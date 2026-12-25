<div class="mt-6">
    <label for="name" class="print-label">Name or nickname</label>
    <input id="name" name="name" class="print-input" autocomplete="given-name" placeholder="e.g. Sam"
        value="{{ ! config('portfolio.static') && is_string(old('name')) ? old('name') : '' }}" maxlength="40" required>
    @unless (config('portfolio.static'))
        @error('name', $errorBag ?? 'default') <p class="print-error" role="alert">{{ $message }}</p> @enderror
    @endunless
</div>
<div class="mt-5">
    <label for="report" class="print-label">Lab report title</label>
    <input id="report" name="report" class="print-input" placeholder="e.g. Database lab 3"
        value="{{ ! config('portfolio.static') && is_string(old('report')) ? old('report') : '' }}" maxlength="100" required>
    @unless (config('portfolio.static'))
        @error('report', $errorBag ?? 'default') <p class="print-error" role="alert">{{ $message }}</p> @enderror
    @endunless
</div>
<div class="mt-5">
    <label for="copies" class="print-label">Number of copies</label>
    <select id="copies" name="copies" class="print-input cursor-pointer" required>
        @for ($copies = 1; $copies <= config('lab_prints.max_copies'); $copies++)
            <option value="{{ $copies }}" @selected(! config('portfolio.static') && old('copies', 1) == $copies)>
                {{ $copies }} {{ $copies === 1 ? 'copy' : 'copies' }}
            </option>
        @endfor
    </select>
    @unless (config('portfolio.static'))
        @error('copies', $errorBag ?? 'default') <p class="print-error" role="alert">{{ $message }}</p> @enderror
    @endunless
</div>
