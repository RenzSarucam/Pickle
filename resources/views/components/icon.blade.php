@props(['name'])
<i data-lucide="{{ $name }}" aria-hidden="true" {{ $attributes->merge(['class'=>'icon']) }}></i>
