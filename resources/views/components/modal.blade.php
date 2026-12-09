@props(['property','title'])
<dialog wire:ignore.self class="modal" x-data="{ open: $wire.entangle('{{ $property }}') }" x-id="['modal-title']" :aria-labelledby="$id('modal-title')" x-effect="if(open && !$el.open) $el.showModal(); if(!open && $el.open) $el.close()" @close="open=false" @cancel.prevent="open=false">
    <div class="modal-heading"><h2 :id="$id('modal-title')">{{ $title }}</h2><button type="button" class="icon-button" @click="open=false" aria-label="Close dialog">×</button></div>
    {{ $slot }}
</dialog>
