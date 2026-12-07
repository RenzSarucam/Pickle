<div>
    <div class="page-heading rankings-heading">
        <div>
            <p class="eyebrow">EARNED ON COURT</p>
            <h1>The geng rankings</h1>
            <p class="muted">Wins lead the way. One player per position.</p>
        </div>
        @if(auth()->user()->role === 'admin')
            <div x-data="rankingsImageExport" class="rankings-export">
                <div class="rankings-export-actions">
                    <button type="button" class="button" x-ref="exportButton" :disabled="busy" @click="open($el.dataset.url)"
                        data-url="{{ route('reports.leaderboard-image', ['period' => $period, 'from' => $from ?: null, 'to' => $to ?: null]) }}">
                        <x-icon name="download"/><span>Export PNG</span>
                    </button>
                    <a class="button secondary" href="{{ route('reports.leaderboard', ['period' => $period, 'from' => $from ?: null, 'to' => $to ?: null]) }}">
                        <x-icon name="download"/>Export Excel
                    </a>
                </div>
                <p class="muted footnote" role="status" x-show="busy" x-cloak>Creating your rankings image…</p>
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
        @endif
    </div>
    <x-errors/>
    <x-statistics-filters/>
    <section class="panel leaderboard-podium"><x-podium :rankings="$rankings"/></section>
    <section class="panel">
        <div class="section-heading"><h2>The full standings</h2><span class="muted">Wins · Win percentage · Point differential · Points scored</span></div>
        <x-ranking-table :rankings="$rankings"/>
    </section>
    <p class="muted footnote">Only completed games count. Skill stars are for shuffling; they never affect rank. Total team points scored break remaining scoring ties. Exact ties are labelled and keep player record order; names do not affect rank.</p>
</div>
