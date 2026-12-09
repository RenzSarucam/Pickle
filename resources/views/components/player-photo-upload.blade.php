@props(['existing' => ''])
<fieldset class="photo-field" x-data="playerPhoto(@js($existing))">
    <legend>Profile picture <span class="muted">(optional)</span></legend>
    <div class="photo-picker" x-show="!cropping">
        <div class="photo-preview">
            <img x-show="preview" :src="preview || undefined" alt="Player photo preview" x-cloak>
            <span x-show="!preview" aria-hidden="true"><x-icon name="users"/></span>
        </div>
        <div class="photo-picker-copy">
            <p class="photo-picker-title" x-text="preview ? 'Looking game-ready.' : 'Put a face to the name.'"></p>
            <p class="muted">Choose a photo, then adjust the crop.</p>
            <div class="photo-actions">
                <button type="button" class="button" x-ref="choose" @click="$refs.file.click()" :disabled="busy" x-text="preview ? 'Change photo' : 'Choose photo'"></button>
                <button type="button" class="text-button" x-show="preview && preview !== @js($existing)" @click="clear" :disabled="busy" x-cloak>Undo photo</button>
            </div>
        </div>
    </div>
    <input type="file" x-ref="file" @change="select" accept="image/jpeg,image/png,image/webp" aria-label="Choose profile picture" hidden>
    <section class="photo-crop" x-show="cropping" x-cloak aria-label="Crop profile picture" @keydown.escape.prevent.stop="if (!busy) cancel()">
        <div class="photo-crop-heading"><strong>Adjust your photo</strong><span class="muted">Square crop</span></div>
        <div class="photo-crop-stage">
            <canvas x-ref="canvas" width="512" height="512" tabindex="0" role="img" aria-label="Photo crop preview. Drag or use arrow keys to reposition." aria-describedby="photo-crop-help"
                @pointerdown="if (!busy) startDrag($event)" @pointermove="if (!busy) dragTo($event)" @pointerup="drag = null" @pointercancel="drag = null" @lostpointercapture="drag = null"
                @keydown.left.prevent="if (!busy) move(-0.05, 0)" @keydown.right.prevent="if (!busy) move(0.05, 0)" @keydown.up.prevent="if (!busy) move(0, -0.05)" @keydown.down.prevent="if (!busy) move(0, 0.05)"></canvas>
        </div>
        <p id="photo-crop-help" class="muted">Drag to reposition, or focus the photo and use arrow keys.</p>
        <label class="photo-zoom">Zoom <input type="range" min="1" max="3" step="0.01" x-model.number="zoom" @input="draw" :disabled="busy"></label>
        <div class="photo-actions">
            <button type="button" class="button" @click="cancel" :disabled="busy">Cancel crop</button>
            <button type="button" class="button primary" @click="apply" :disabled="busy" x-text="busy ? 'Uploading…' : 'Use photo'"></button>
        </div>
    </section>
    <p class="photo-hint muted">JPEG, PNG, or WebP · up to 2 MB</p>
    <p class="photo-hint" role="status" x-show="busy" x-cloak>Preparing photo…</p>
    <p class="photo-error" role="alert" x-show="error" x-text="error" x-cloak></p>
    @error('photo')<p class="photo-error" role="alert">{{ $message }}</p>@enderror
</fieldset>
