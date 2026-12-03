@props(['player'])
<span {{ $attributes->merge(['class'=>'avatar']) }}>@if($player->profile_photo)<img src="{{ \App\Support\Media::url($player->profile_photo) }}" alt="" loading="lazy">@else{{ $player->initials }}@endif</span>
