@props(['rankings'])
@if($rankings->isNotEmpty())
<div class="podium" aria-label="Top three competitive ranks">
@foreach([2,1,3] as $place)<div class="podium-place place-{{ $place }}"><div class="podium-people">@forelse($rankings->where('rank',$place) as $r)<a href="/players/{{ $r['player_id'] }}" class="podium-person"><x-player-avatar :player="$r['player']"/><strong>{{ $r['player']->nickname ?: $r['player']->full_name }}</strong><small>{{ $r['wins'] }} {{ Str::plural('win',$r['wins']) }} · {{ $r['win_percentage'] }}%</small></a>@empty<span class="muted">No rank {{ $place }}</span>@endforelse</div><div class="podium-block">@if($place===1)<x-icon name="trophy"/>@endif<span>{{ str_pad($place,2,'0',STR_PAD_LEFT) }}</span></div></div>@endforeach
</div>
@if($rankings->where('rank',1)->count()>1)<p class="muted center">First place is shared. Equal results receive equal ranks.</p>@endif
@else<div class="empty compact"><x-icon name="trophy"/><h3>The first win starts here.</h3><p>Rankings appear after a completed game.</p></div>@endif
