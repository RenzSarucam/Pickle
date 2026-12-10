@props(['url', 'spreadsheetUrl', 'spreadsheetLabel' => 'Export Excel', 'spreadsheetClass' => 'secondary'])
<div x-data="rankingsImageExport" class="rankings-export">
    <div class="rankings-export-actions">
        <button type="button" class="button" x-ref="exportButton" :disabled="busy" @click="open($el.dataset.url)" data-url="{{ $url }}">
            <x-icon name="download"/><span>Export PNG</span>
        </button>
        <a class="button {{ $spreadsheetClass }}" href="{{ $spreadsheetUrl }}"><x-icon name="download"/>{{ $spreadsheetLabel }}</a>
    </div>
    <p class="muted footnote" role="status" x-show="busy" x-cloak>Creating your standings image…</p>
    <p class="error" role="alert" x-show="error && !$refs.preview?.open" x-text="error" x-cloak></p>
    <dialog x-ref="preview" class="modal rankings-export-dialog" aria-labelledby="rankings-export-title" @close="clear(); $refs.exportButton.focus()" wire:ignore>
        <div class="modal-heading">
            <div><h2 id="rankings-export-title">Rankings image preview</h2><p class="muted" x-text="period"></p></div>
            <button type="button" class="icon-button" aria-label="Close image preview" @click="$refs.preview.close()">×</button>
        </div>
        <p class="muted">Top 3 on the podium. Every remaining player in rank order.</p>
        <p class="muted footnote" x-show="images.length > 1">Long rankings are split into numbered images. Download each to include everyone.</p>
        <p class="error" role="alert" x-show="error" x-text="error" x-cloak></p>
        <div class="rankings-export-images">
            <template x-for="image in images" :key="image.url">
                <section class="rankings-export-image">
                    <div class="rankings-export-image-actions">
                        <p class="muted" x-text="image.label"></p>
                        <button type="button" class="button" @click="download(image)" :disabled="downloading">Download PNG</button>
                    </div>
                    <img :src="image.url" :alt="image.label + ' — podium and player standings'">
                </section>
            </template>
        </div>
    </dialog>
</div>
