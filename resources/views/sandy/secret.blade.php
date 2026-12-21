<label for="{{ $key }}">{{ $label }}</label>
<div class="secret">
    <input id="{{ $key }}" name="{{ $key }}" type="password" autocomplete="{{ $current ? 'current-password':'new-password' }}" @required(!$profile || $current) @if(!$current) minlength="8" maxlength="72" @endif placeholder="{{ $current ? 'Masukkan kata sandi' : ($key === 'password' ? 'Minimal 8 karakter' : 'Ulangi kata sandi') }}">
    <button type="button" aria-label="Tampilkan kata sandi" aria-pressed="false" aria-controls="{{ $key }}">
        <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M2 12Q12 -3 22 12Q12 27 2 12Z"/><circle cx="12" cy="12" r="3"/><path class="slash" d="M3 3L21 21"/></svg>
    </button>
</div>
