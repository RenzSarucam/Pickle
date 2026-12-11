@persist('app-update-banner')
<aside id="app-update-banner" class="app-update-banner" aria-label="Application update" hidden>
    <div class="app-update-inner">
        <span class="app-update-symbol" aria-hidden="true"><x-icon name="refresh-cw"/></span>
        <div class="app-update-copy" role="status" aria-live="polite" aria-atomic="true">
            <strong>New update available</strong>
            <p data-update-message>A fresh version of Pickle Geng is ready.</p>
        </div>
        <div class="app-update-actions">
            <button type="button" class="button app-update-later" data-update-later title="Remind me again in 20 minutes">Later</button>
            <button type="button" class="button primary" data-update-now><span>Update now</span><x-icon name="arrow-up-right"/></button>
        </div>
    </div>
</aside>
@endpersist
