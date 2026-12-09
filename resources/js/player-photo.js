export function cropBounds(width, height, zoom, panX, panY) {
    const size = Math.min(width, height) / zoom;
    return {
        x: (width - size) * (1 - Math.max(-1, Math.min(1, panX))) / 2,
        y: (height - size) * (1 - Math.max(-1, Math.min(1, panY))) / 2,
        size,
    };
}

if (typeof window !== 'undefined') window.playerPhoto = (existing = '') => ({
    preview: existing, draft: '', image: null, zoom: 1, panX: 0, panY: 0,
    cropping: false, busy: false, error: '', drag: null, version: 0,
    init() {
        this.state();
        this.$watch('$wire.showForm', open => { if (!open) this.reset(); });
    },
    state() { this.$dispatch('photo-state', { pending: this.cropping || this.busy }); },
    async select(event) {
        const file = event.target.files[0];
        event.target.value = '';
        if (!file) return;
        this.error = '';
        if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 2097152) {
            this.error = 'Choose a JPEG, PNG, or WebP image up to 2 MB.';
            return;
        }
        const version = ++this.version;
        this.busy = true;
        this.state();
        const url = URL.createObjectURL(file);
        try {
            const image = new Image();
            image.src = url;
            await image.decode();
            if (version !== this.version) return;
            if (image.naturalWidth > 4096 || image.naturalHeight > 4096) {
                throw new Error('Choose an image no larger than 4096 × 4096 pixels.');
            }
            this.image = image;
            this.zoom = 1;
            this.panX = this.panY = 0;
            this.cropping = true;
            await this.$nextTick();
            this.draw();
            requestAnimationFrame(() => {
                if (version === this.version && this.cropping) this.$refs.canvas.focus();
            });
        } catch (error) {
            if (version === this.version) this.error = error.message.startsWith('Choose') ? error.message : 'This image could not be opened. Choose another photo.';
        } finally {
            URL.revokeObjectURL(url);
            if (version === this.version) { this.busy = false; this.state(); }
        }
    },
    draw() {
        if (!this.image) return;
        const canvas = this.$refs.canvas;
        const { x, y, size } = cropBounds(this.image.naturalWidth, this.image.naturalHeight, this.zoom, this.panX, this.panY);
        const context = canvas.getContext('2d');
        context.fillStyle = '#ffffff';
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.drawImage(this.image, x, y, size, size, 0, 0, canvas.width, canvas.height);
    },
    move(dx, dy) {
        this.panX = Math.max(-1, Math.min(1, this.panX + dx));
        this.panY = Math.max(-1, Math.min(1, this.panY + dy));
        this.draw();
    },
    startDrag(event) {
        this.drag = { x: event.clientX, y: event.clientY };
        event.target.setPointerCapture(event.pointerId);
    },
    dragTo(event) {
        if (!this.drag || !this.image) return;
        const size = Math.min(this.image.naturalWidth, this.image.naturalHeight) / this.zoom;
        const scale = size / this.$refs.canvas.getBoundingClientRect().width;
        const dx = this.image.naturalWidth - size;
        const dy = this.image.naturalHeight - size;
        this.move(dx ? (event.clientX - this.drag.x) * scale * 2 / dx : 0, dy ? (event.clientY - this.drag.y) * scale * 2 / dy : 0);
        this.drag = { x: event.clientX, y: event.clientY };
    },
    cancel() {
        this.cropping = false;
        this.image = null;
        this.drag = null;
        this.state();
        requestAnimationFrame(() => this.$refs.choose?.focus());
    },
    async apply() {
        if (this.busy || !this.image) return;
        this.busy = true;
        this.error = '';
        this.state();
        const version = this.version;
        try {
            const blob = await new Promise(resolve => this.$refs.canvas.toBlob(resolve, 'image/jpeg', 0.9));
            if (!blob) throw new Error('Image conversion failed');
            if (version !== this.version) return;
            const url = URL.createObjectURL(blob);
            this.draft = url;
            this.$wire.upload('photo', new File([blob], 'profile.jpg', { type: 'image/jpeg' }), () => {
                if (version !== this.version) { URL.revokeObjectURL(url); return; }
                if (this.preview !== existing) URL.revokeObjectURL(this.preview);
                this.preview = url;
                this.draft = '';
                this.busy = false;
                this.cancel();
            }, () => {
                URL.revokeObjectURL(url);
                if (version !== this.version) return;
                this.draft = '';
                this.busy = false;
                this.error = 'Photo upload failed. Please try again.';
                this.state();
            });
        } catch {
            if (version !== this.version) return;
            this.busy = false;
            this.error = 'The crop could not be applied. Please try again.';
            this.state();
        }
    },
    clear() {
        if (this.preview !== existing) URL.revokeObjectURL(this.preview);
        this.preview = existing;
        this.$wire.set('photo', null);
    },
    reset() {
        ++this.version;
        if (this.draft) this.$wire.cancelUpload('photo');
        if (this.preview !== existing) URL.revokeObjectURL(this.preview);
        if (this.draft) URL.revokeObjectURL(this.draft);
        this.preview = existing;
        this.draft = '';
        this.image = null;
        this.cropping = this.busy = false;
        this.drag = null;
        this.error = '';
        this.state();
    },
    destroy() {
        ++this.version;
        if (this.draft) this.$wire.cancelUpload('photo');
        if (this.preview !== existing) URL.revokeObjectURL(this.preview);
        if (this.draft) URL.revokeObjectURL(this.draft);
    },
});
