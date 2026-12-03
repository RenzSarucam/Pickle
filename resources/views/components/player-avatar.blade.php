@props(['player'])
<span {{ $attributes->merge(['class'=>'avatar']) }}>@if($player->profile_photo)<img src="{{ Storage::disk('public')->url($player->profile_photo) }}" alt="" loading="lazy">@else{{ $player->initials }}@endif</span>
