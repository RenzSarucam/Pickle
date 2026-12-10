@persist('page-loader')
<div id="page-loader" class="pg-page-loader" role="dialog" aria-modal="true" aria-labelledby="page-loader-title" tabindex="-1" hidden>
    <div class="pg-loader-content">
        <span class="pg-loader-mark" aria-hidden="true">pg</span>
        <p id="page-loader-title" class="pg-loader-title">Pickle Geng</p>
        <p class="pg-loader-tagline">Play. Shuffle. Repeat.</p>
        <div class="pg-loader-track" aria-hidden="true"></div>
        <p class="pg-loader-message" role="status" aria-live="polite" aria-atomic="true">Getting the court ready…</p>
        <div class="pg-loader-actions" hidden>
            <button type="button" data-loader-retry>Retry</button>
            <button type="button" data-loader-cancel hidden>Stay on this page</button>
        </div>
    </div>
</div>
@endpersist
<script data-navigate-once>window.picklePageLoading?.mount();</script>
