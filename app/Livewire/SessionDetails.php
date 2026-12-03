<?php

namespace App\Livewire;

use App\Data\StatisticsFilter;
use App\Models\OpenPlaySession;
use App\Services\LeaderboardService;
use App\Services\StatisticsService;
use Livewire\Attributes\Locked;
use Livewire\Component;

class SessionDetails extends Component
{
    #[Locked]
    public int $sessionId;

    public function mount(OpenPlaySession $session): void
    {
        $this->sessionId = $session->id;
    }

    public function render()
    {
        $s = OpenPlaySession::with(['courts', 'memberships.player', 'memberships.logs.performer', 'matches.court', 'matches.participants.player'])->findOrFail($this->sessionId);
        $filter = new StatisticsFilter('current_session', $s->id);

        return view('livewire.session-details', ['session' => $s, 'rankings' => app(LeaderboardService::class)->rank($filter), 'stats' => app(StatisticsService::class)->players($filter)->whereIn('player_id', $s->memberships->pluck('player_id'))])->layout('components.layouts.app', ['title' => $s->name]);
    }
}
