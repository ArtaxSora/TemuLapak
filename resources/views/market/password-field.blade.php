@php($isRegistration = $isRegistration ?? false)
<div class="password-field">
    <label for="{{ $passwordId }}">Kata sandi{{ $isRegistration ? ' *' : '' }}</label>
    <div class="password-control">
        <input id="{{ $passwordId }}" name="password" type="password" required
            autocomplete="{{ $isRegistration ? 'new-password' : 'current-password' }}"
            @if($isRegistration) minlength="8" maxlength="72" aria-describedby="password-requirements" @endif
            @error('password') aria-invalid="true" @enderror>
        <button type="button" hidden data-password-toggle aria-controls="{{ $passwordId }}" aria-label="Tampilkan kata sandi">
            <svg class="password-eye" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6-10-6-10-6Z"/>
                <circle cx="12" cy="12" r="2.5"/>
            </svg>
            <svg class="password-eye-off" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m3 3 18 18M10.5 6.1c.5-.1 1-.1 1.5-.1 6.4 0 10 6 10 6a16 16 0 0 1-3 3.3M6.2 7.9A16.2 16.2 0 0 0 2 12s3.6 6 10 6a10 10 0 0 0 4.1-.9"/>
            </svg>
        </button>
    </div>
</div>
@once
    <script defer src="/password-toggle.js?v=2"></script>
@endonce
