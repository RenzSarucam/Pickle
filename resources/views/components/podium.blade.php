@props(['rankings'])
@if($rankings->isNotEmpty())
<div class="podium" aria-label="Top three players">
@foreach([2,1,3] as $place)
    @php($r = $rankings->firstWhere('rank', $place))
    <div class="podium-place place-{{ $place }}"><div class="podium-people">
        @if($r)<a href="/players/{{ $r['player_id'] }}" class="podium-person"><span class="podium-avatar"><span class="podium-crown" aria-hidden="true"><x-icon name="crown"/></span><x-player-avatar :player="$r['player']"/></span><strong>{{ $r['player']->nickname ?: $r['player']->full_name }}</strong><small>{{ $r['wins'] }} {{ Str::plural('win',$r['wins']) }} · {{ $r['win_percentage'] }}%</small><small>{{ $r['win_points'] }} win points · {{ $r['loss_points'] }} loss points</small>@if($r['scoring_tied'] ?? false)<small class="ranking-tie-label">Equal scoring stats</small>@endif</a>
        @else<span class="muted">No rank {{ $place }}</span>@endif
    </div><div class="podium-block">@if($place===1)<x-icon name="trophy"/>@endif<span>{{ str_pad($place,2,'0',STR_PAD_LEFT) }}</span></div></div>
@endforeach
</div>
<p class="muted podium-ranking-note">Wins → Win percentage → Point differential → Total team points scored. Exact scoring ties keep player record order.</p>
@else<div class="empty compact"><x-icon name="trophy"/><h3>The first win starts here.</h3><p>Rankings appear after a completed game.</p></div>@endif
