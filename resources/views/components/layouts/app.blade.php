<!DOCTYPE html>
<html lang="en" data-theme="{{ auth()->check() ? (\App\Models\UserPreference::where('user_id', auth()->id())->value('theme') ?? 'dark') : 'dark' }}" data-type="software">
<head>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#101722"><meta name="description" content="Pickle Geng — pickleball open play, fair court rotation, and community results.">
    <meta name="page-type" content="software"><meta name="site-kind" content="software">
    <title>Pickle Geng</title>
    @auth
        <meta name="pickle-release" content="{{ app(\App\Support\AppRelease::class)->current() ?? '' }}">
        <meta name="pickle-release-url" content="{{ route('app.release', [], false) }}">
    @endauth
    <script>
        (() => {
            const restoreTheme = () => {
                try {
                    const theme = localStorage.getItem('pickle-theme');
                    if (theme === 'dark' || theme === 'light') {
                        document.documentElement.dataset.theme = theme;
                    }
                } catch (e) {}
                document.dispatchEvent(new CustomEvent('pickle-theme-changed'));
            };
            restoreTheme();
            document.addEventListener('livewire:navigated', restoreTheme);
        })();
    </script>
    <style>{!! file_get_contents(resource_path('css/page-loading.css')) !!}</style>
    <script>{!! file_get_contents(resource_path('js/page-loading.js')) !!}</script>
    @if(\Illuminate\Support\Facades\Vite::isRunningHot())
        @vite(['resources/css/app.css','resources/js/app.js'])
    @else
        {{-- Full visits paint the loader first; navigations match the already-loaded link for Livewire deduplication. --}}
        <link rel="stylesheet" data-pickle-styles href="{{ \Illuminate\Support\Facades\Vite::asset('resources/css/app.css') }}" media="{{ request()->hasHeader('X-Livewire-Navigate') ? 'all' : 'print' }}" onload="this.media='all'; document.dispatchEvent(new Event('pickle:styles-ready'))">
        <noscript><link rel="stylesheet" href="{{ \Illuminate\Support\Facades\Vite::asset('resources/css/app.css') }}"></noscript>
        @vite(['resources/js/app.js'])
    @endif
    @livewireStyles
</head>
<body>
<x-page-loader/>
<div id="page-content">
<a class="skip-link" href="#main">Skip to content</a>
@auth
@php($nav=[['dashboard','/','layout-dashboard','Dashboard'],['open-play','/open-play','shuffle','Open Play'],['players','/players','users','Players'],['waiting-queue','/waiting-queue','list-ordered','Waiting Queue'],['leaderboard','/leaderboard','trophy','Leaderboard'],['statistics','/statistics','chart-no-axes-combined','Statistics'],['game-history','/game-history','history','Game History'],['session-history','/session-history','calendar-days','Session History'],['settings','/settings','settings','Settings']])
<aside class="sidebar">
    <a wire:navigate href="/" class="brand" aria-label="Pickle Geng home">
        @if($logo=\App\Models\Setting::where('key','logo')->value('value'))<img src="{{ \App\Support\Media::url($logo) }}" alt="Pickle Geng" class="brand-logo">@else<span class="brand-mark" aria-hidden="true">p<span>g</span></span><span>pickle<span class="accent">geng</span><small>Play. Shuffle. Repeat.</small></span>@endif
    </a>
    <p class="nav-label">THE CLUBHOUSE</p>
    <nav aria-label="Main navigation">@foreach($nav as [$route,$url,$icon,$label])<a wire:navigate href="{{ $url }}" class="nav-item {{ request()->routeIs($route.'*')?'selected':'' }}" @if(request()->routeIs($route.'*')) aria-current="page" @endif><x-icon :name="$icon"/><span>{{ $label }}</span></a>@endforeach</nav>
</aside>
<div class="app-shell">
    <header class="topbar"><span class="topbar-label">THE OPEN PLAY DESK</span><div class="topbar-actions"><x-visitor-date/><livewire:theme-toggle/><x-account-menu/></div></header>
    <x-app-update-banner/>
    <main id="main" class="main-content">{{ $slot }}</main>
    <footer class="app-footer"><span>Copyright © 2026 Renz Carljansen Sarucam.</span></footer>
</div>
<nav class="bottom-nav" aria-label="Mobile navigation"><a wire:navigate href="/"><x-icon name="layout-dashboard"/><span>Home</span></a><a wire:navigate href="/open-play"><x-icon name="shuffle"/><span>Open Play</span></a><a wire:navigate href="/players"><x-icon name="users"/><span>Players</span></a><a wire:navigate href="/leaderboard"><x-icon name="trophy"/><span>Rankings</span></a><button type="button" onclick="document.getElementById('more-menu').showModal()"><x-icon name="more-horizontal"/><span>More</span></button></nav>
<dialog id="more-menu" class="modal more-menu" aria-label="More navigation"><div class="modal-heading"><h2>The clubhouse</h2><button class="icon-button" type="button" onclick="this.closest('dialog').close()" aria-label="Close navigation">×</button></div>@foreach($nav as [$route,$url,$icon,$label])<a wire:navigate class="nav-item" href="{{ $url }}"><x-icon :name="$icon"/>{{ $label }}</a>@endforeach</dialog>
@else
<main id="main" class="guest-shell">{{ $slot }}</main>
@endauth
<div class="toast" role="status" x-data="{message:'', visible:false}" x-show="visible" x-cloak @toast.window="message=$event.detail.message; visible=true; setTimeout(()=>visible=false,4500)" x-transition><x-icon name="check"/><span x-text="message"></span></div>
</div>
@livewireScripts
</body></html>
