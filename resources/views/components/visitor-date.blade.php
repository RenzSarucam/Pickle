@php
    $location = \App\Support\VisitorLocation::fromRequest(request());
    $localNow = now($location->timezone);
@endphp
<span class="date" title="{{ $location->detected ? 'Approximate location based on your network' : 'Default location: Davao' }}" x-data="visitorDate(@js($location->timezone), {{ $localNow->getTimestampMs() }})" x-init="start()">
    <time datetime="{{ $localNow->toIso8601String() }}" x-text="display" :datetime="instant">{{ $localNow->format('D, M j, Y') }}</time>
    <small class="visitor-city">{{ $location->city }}</small>
</span>
