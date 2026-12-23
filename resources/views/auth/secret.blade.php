<div class="flex flex-col gap-1.5">
    <label for="{{ $key }}" class="font-display text-sm font-medium text-black">{{ $label }}</label>
    <div class="relative flex items-center">
        <input
            id="{{ $key }}"
            name="{{ $key }}"
            type="password"
            autocomplete="{{ $current ? 'current-password' : 'new-password' }}"
            @required(!$profile || $current)
            @if(!$current) minlength="8" maxlength="72" @endif
            placeholder="{{ $current ? 'Masukkan kata sandi' : ($key === 'password' ? 'Minimal 8 karakter' : 'Ulangi kata sandi') }}"
            class="h-12 w-full rounded-full border border-black/20 bg-white pl-4 pr-11 text-sm text-stone-950 placeholder:text-neutral-400 focus:border-stone-950 focus:outline-none focus:ring-2 focus:ring-stone-950/10"
        >
        <button
            type="button"
            aria-label="Tampilkan kata sandi"
            aria-pressed="false"
            aria-controls="{{ $key }}"
            class="absolute right-3 flex h-8 w-8 cursor-pointer items-center justify-center rounded-full text-neutral-400 transition hover:text-stone-950"
        >
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                <path d="M2 12Q12 -3 22 12Q12 27 2 12Z"/>
                <circle cx="12" cy="12" r="3"/>
                <path class="slash" d="M3 3L21 21"/>
            </svg>
        </button>
    </div>
</div>
