<div class="account-menu" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.prevent.stop="open = false; $refs.trigger.focus()">
    <button type="button" class="account-trigger" x-ref="trigger" aria-label="Open account menu" aria-controls="account-dropdown" :aria-expanded="open" @click="open = !open; if (open) $nextTick(() => $refs.logout.focus())">
        <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
    </button>
    <div id="account-dropdown" class="account-dropdown" x-show="open" x-cloak>
        <div class="account-details"><strong>{{ auth()->user()->name }}</strong><small>{{ ucfirst(auth()->user()->role) }}</small></div>
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="account-logout" x-ref="logout">Log out</button>
        </form>
    </div>
</div>
