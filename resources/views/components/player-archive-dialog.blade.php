<dialog
    wire:ignore.self
    class="modal player-archive-dialog"
    tabindex="-1"
    x-data="playerArchiveDialog($wire)"
    x-id="['archive-title', 'archive-description']"
    :aria-labelledby="$id('archive-title')"
    :aria-describedby="$id('archive-description')"
    x-effect="sync(open)"
    @cancel.prevent="if (!pending) open = false"
    @keydown.tab="trapFocus($event)"
    @close="open = false"
    @player-archive-trigger.window="trigger = $event.detail.element"
>
    <form @submit.prevent="confirm()">
        <div class="archive-dialog-body">
            <div class="archive-dialog-top">
                <span class="archive-dialog-symbol"><x-icon name="archive"/></span>
                <button type="button" class="icon-button" aria-label="Close archive dialog" @click="open = false" :disabled="pending">×</button>
            </div>
            <p class="eyebrow">PLAYER DIRECTORY</p>
            <h2 :id="$id('archive-title')">Archive player?</h2>
            <p class="archive-dialog-description" :id="$id('archive-description')">
                <strong>{{ $this->archivePlayerName }}</strong> will be removed from the active player list.
            </p>
            <div class="archive-history-note">
                <x-icon name="history"/>
                <div><strong>Their history stays with the geng.</strong><p>Game history and statistics will be preserved.</p></div>
            </div>
            @error('archive')<p class="archive-dialog-error" role="alert">{{ $message }}</p>@enderror
            <p class="archive-dialog-error" role="alert" x-show="error" x-text="error" x-cloak></p>
            <p class="sr-only" role="status" x-text="pending ? 'Archiving player. Please wait.' : ''"></p>
        </div>
        <div class="archive-dialog-footer">
            <button type="button" class="button" autofocus x-ref="cancel" @click="open = false" :disabled="pending">Cancel</button>
            <button type="submit" class="button primary" :disabled="pending" :aria-busy="pending">
                <x-icon name="archive"/>
                <span x-text="pending ? 'Archiving…' : 'Archive player'">Archive player</span>
            </button>
        </div>
    </form>
</dialog>
