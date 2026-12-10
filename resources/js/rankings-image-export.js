import { renderRankingsImages } from './rankings-poster';

class ExportError extends Error {}

window.rankingsImageExport = () => ({
    busy: false, downloading: false, images: [], error: '', period: '', url: '', controller: null, disposed: false,
    clear() {
        this.controller?.abort();
        this.controller = null;
        this.images.forEach(image => URL.revokeObjectURL(image.url));
        this.images = [];
        this.error = '';
    },
    destroy() {
        this.disposed = true;
        this.clear();
    },
    async authorizedResponse(method = 'GET') {
        this.controller = new AbortController();
        const response = await fetch(this.url, {
            method, credentials: 'same-origin', cache: 'no-store',
            headers: { Accept: 'application/json' }, signal: this.controller.signal,
        });
        if (response.redirected || response.status === 401 || response.status === 403) {
            throw new ExportError('Your access has changed. Sign in with an active staff account with permission to export.');
        }
        if (response.status === 422) throw new ExportError('Check the selected dates, then try again.');
        if (!response.ok || !response.headers.get('content-type')?.includes('application/json')) {
            throw new ExportError('Could not load the rankings. Please try again.');
        }
        return response;
    },
    async open(url) {
        if (this.busy) return;
        this.clear();
        this.url = url;
        this.busy = true;
        try {
            const snapshot = await (await this.authorizedResponse()).json();
            if (!snapshot.players.length) throw new ExportError('No completed games for this period yet.');
            const rendered = await renderRankingsImages(snapshot);
            if (this.disposed) return;
            this.images = rendered.map((image, index) => ({
                url: URL.createObjectURL(image.blob), filename: image.filename,
                label: `Rankings image ${index + 1} of ${rendered.length}`,
            }));
            this.period = snapshot.period;
            await this.$nextTick();
            if (!this.disposed) this.$refs.preview.showModal();
        } catch (error) {
            if (!this.disposed && error.name !== 'AbortError') {
                this.error = error instanceof ExportError ? error.message : 'Could not create the image. Please try again.';
            }
        } finally {
            this.busy = false;
        }
    },
    async download(image) {
        if (this.downloading) return;
        this.downloading = true;
        this.error = '';
        try {
            // The preview may have remained open after account access changed.
            await this.authorizedResponse('HEAD');
            if (this.disposed || !this.$refs.preview.open) return;
            const link = document.createElement('a');
            link.href = image.url;
            link.download = image.filename;
            document.body.appendChild(link);
            link.click();
            link.remove();
        } catch (error) {
            if (!this.disposed && error.name !== 'AbortError') {
                this.error = error instanceof ExportError ? error.message : 'Could not download the image. Please try again.';
            }
        } finally {
            this.downloading = false;
        }
    },
});
