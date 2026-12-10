<div>
    <div class="page-heading rankings-heading">
        <div>
            <p class="eyebrow">EARNED ON COURT</p>
            <h1>The geng rankings</h1>
            <p class="muted">Wins lead the way. One player per position.</p>
        </div>
        @if(auth()->user()->role === 'admin')
            <x-rankings-image-export
                :url="route('reports.leaderboard-image', ['period' => $period, 'from' => $from ?: null, 'to' => $to ?: null])"
                :spreadsheet-url="route('reports.leaderboard', ['period' => $period, 'from' => $from ?: null, 'to' => $to ?: null])"/>
        @endif
    </div>
    <x-errors/>
    <x-statistics-filters/>
    <section class="panel leaderboard-podium"><x-podium :rankings="$rankings"/></section>
    <section class="panel">
        <div class="section-heading"><h2>The full standings</h2><span class="muted">Wins · Win percentage · Point differential · Points scored</span></div>
        <x-ranking-table :rankings="$rankings"/>
    </section>
    <p class="muted footnote">Only completed games count. Skill stars are for shuffling; they never affect rank. Total team points scored break remaining scoring ties. Exact ties are labelled and keep player record order; names do not affect rank.</p>
</div>
