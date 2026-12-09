import test from 'node:test';
import assert from 'node:assert/strict';
import { cropBounds } from '../../resources/js/player-photo.js';

test('portrait crop covers the frame and stays inside image at either edge', () => {
    assert.deepEqual(cropBounds(600, 1200, 1, 0, 0), { x: 0, y: 300, size: 600 });
    assert.deepEqual(cropBounds(600, 1200, 1, 1, -1), { x: 0, y: 600, size: 600 });
});

test('zoom and pan cannot expose blank pixels in landscape photos', () => {
    assert.deepEqual(cropBounds(1200, 600, 2, -1, 1), { x: 900, y: 0, size: 300 });
    assert.deepEqual(cropBounds(1200, 600, 2, 1, -1), { x: 0, y: 300, size: 300 });
});
