@props(['session'])
<div class="end-session-control" wire:key="end-session-{{ $session->id }}" x-data x-on:session-ended.window="if ($event.detail.sessionId === {{ $session->id }}) $refs.confirm.close()">
    <button type="button" class="button small danger-outline" x-ref="trigger" @click="$refs.confirm.showModal(); $refs.cancel.focus()">End session</button>
    <dialog class="modal end-session-modal" x-ref="confirm" wire:ignore.self wire:loading.attr="data-busy" wire:target="end" @cancel="if ($el.hasAttribute('data-busy')) $event.preventDefault()" @close="$refs.trigger.focus()" aria-labelledby="end-session-title-{{ $session->id }}" aria-describedby="end-session-copy-{{ $session->id }}">
        <div class="modal-heading">
            <span class="end-session-symbol" aria-hidden="true"><x-icon name="calendar-days"/></span>
            <button type="button" class="icon-button" aria-label="Close confirmation" @click="$refs.confirm.close()" wire:loading.attr="disabled" wire:target="end">&times;</button>
        </div>
        <h2 id="end-session-title-{{ $session->id }}">End this session?</h2>
        <p class="end-session-name">{{ $session->name }}</p>
        <div id="end-session-copy-{{ $session->id }}" class="end-session-copy">
            <p>No new games will be assigned.</p>
            <ul><li>Unstarted games will be cancelled and players released.</li><li>Games already in progress can finish, and their results will still be recorded.</li></ul>
        </div>
        @error('session')<p class="alert danger" role="alert">{{ $message }}</p>@enderror
        <p class="alert warning" wire:offline>You're offline. Reconnect before ending the session.</p>
        <div class="end-session-actions">
            <button type="button" class="button" x-ref="cancel" @click="$refs.confirm.close()" wire:loading.attr="disabled" wire:target="end">Cancel</button>
            <button type="button" class="button danger-button" wire:click="end({{ $session->id }})" wire:loading.attr="disabled" wire:target="end">
                <span wire:loading.remove wire:target="end">Yes, end session</span>
                <span wire:loading wire:target="end" class="action-spinner" aria-hidden="true"></span>
                <span wire:loading wire:target="end">Ending session…</span>
            </button>
        </div>
        <p class="sr-only" role="status" wire:loading wire:target="end">Ending session. Please wait.</p>
    </dialog>
</div>
