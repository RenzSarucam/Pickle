<x-layouts.app title="Staff login">
<div class="login-scene"><div class="login-brand"><a href="/login" class="brand"><span class="brand-mark">p<span>g</span></span><span>pickle<span class="accent">geng</span></span></a><h1>Play.<br>Shuffle.<br><span class="accent">Repeat.</span></h1><p>A little less organizing.<br>A lot more time on court.</p><div class="court-art" aria-hidden="true"><div></div><span>OPEN PLAY, TOGETHER.</span></div></div>
<section class="login-panel">
    <span class="eyebrow">WELCOME TO THE CLUBHOUSE</span>
    <h2>Ready for a good game?</h2>
    <p class="muted">Sign in to manage your community’s open play.</p>
    <form method="post" action="/login" class="form-stack" x-data="staffLogin()" @submit.prevent="submit($el)" @pageshow.window="if ($event.persisted) { busy = false; status = 'idle'; }">
        @csrf
        @if($errors->any())<div x-show="!attempted"><x-errors/></div>@endif
        <div class="alert danger signin-error" role="alert" tabindex="-1" x-ref="error" x-show="error" x-cloak x-transition.opacity.duration.150ms>
            <span x-text="error"></span>
            <button type="button" class="text-button" x-show="needsRefresh" @click="window.location.reload()">Refresh sign-in page</button>
        </div>
        <div><label>Email address
            <input type="email" name="email" value="{{ old('email') }}" required autocomplete="username" autofocus :aria-invalid="Boolean(fieldErrors.email)" :aria-describedby="fieldErrors.email ? 'signin-email-error' : null">
        </label>
        <small id="signin-email-error" class="signin-field-error" x-show="fieldErrors.email" x-text="fieldErrors.email" x-cloak></small></div>
        <div><label>Password
            <input type="password" name="password" required autocomplete="current-password" :aria-invalid="Boolean(fieldErrors.password)" :aria-describedby="fieldErrors.password ? 'signin-password-error' : null">
        </label>
        <small id="signin-password-error" class="signin-field-error" x-show="fieldErrors.password" x-text="fieldErrors.password" x-cloak></small></div>
        <label class="check-label"><input type="checkbox" name="remember" value="1">Keep me signed in on this device</label>
        <button class="button primary login-submit" type="submit" :disabled="busy" :aria-busy="busy" :class="{ 'is-loading': busy && status !== 'success', 'is-success': status === 'success' }">
            <span class="signin-button-sheen" aria-hidden="true" x-show="busy && status !== 'success'" x-cloak></span>
            <span class="signin-button-content">
                <span class="signin-button-icon" aria-hidden="true">
                    <span x-show="!busy"><x-icon name="log-in"/></span>
                    <span class="signin-spinner" x-show="busy && status !== 'success'" x-cloak><span class="signin-ball"></span></span>
                    <span class="signin-success-icon" x-show="status === 'success'" x-cloak><x-icon name="check"/></span>
                </span>
                <span class="signin-label" x-text="!busy ? 'Sign in' : status === 'success' ? 'Signed in' : 'Signing in…'">Sign in</span>
            </span>
        </button>
        <p class="signin-status" role="status" aria-live="polite" aria-atomic="true" :class="{ 'is-active': busy }" x-text="!busy ? '' : status === 'success' ? 'You’re signed in. Opening your dashboard…' : 'Checking your account…'"></p>
    </form>
    <p class="login-note">Staff access only. Ask your administrator for an account.</p>
    <p class="login-note">Copyright © 2026 Renz Carljansen Sarucam.</p>
</section></div>
</x-layouts.app>
