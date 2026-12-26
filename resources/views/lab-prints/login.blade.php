<x-print-layout title="Admin sign in">
    <div class="print-panel mx-auto max-w-md">
        <x-icon name="printer" class="mb-5 size-9 text-accent" />
        <h1 class="print-title">Admin dashboard</h1>
        <p class="mt-2 text-muted">Sign in to manage lab prints, check tickets and review payments.</p>

        <form method="POST" action="{{ route('lab-prints.login.store') }}" class="mt-7">
            @csrf
            <label for="username" class="print-label">Username</label>
            <input type="text" id="username" name="username" class="print-input" autocomplete="username" autocapitalize="none" spellcheck="false" required maxlength="64">
            <div class="mt-1 flex items-center justify-between">
                <label for="password" class="text-sm font-bold">Password</label>
                <button hidden type="button" class="print-link min-h-11 cursor-pointer text-sm" data-show-password aria-controls="password">Show password</button>
            </div>
            <input type="password" id="password" name="password" class="print-input" autocapitalize="none" spellcheck="false" autocomplete="current-password" required>
            @error('password') <p class="print-error" role="alert">{{ $message }}</p> @enderror
            <button class="print-action mt-6 w-full">Sign in <x-icon name="forward" class="size-5" /></button>
        </form>
    </div>
</x-print-layout>
