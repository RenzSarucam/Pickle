<?php

namespace App\Livewire;

use App\Data\StatisticsFilter;
use App\Models\GameMatch;
use App\Models\OpenPlaySession;
use App\Models\Player;
use App\Services\CourtAssignmentService;
use App\Services\LeaderboardService;
use App\Services\OpenPlaySessionService;
use App\Services\SessionTimerService;
use Livewire\Component;

class Dashboard extends Component
{
    public int $extension = 15;

    public string $courtName = '';

    public function refreshSession(): void
    {
        if ($id = $this->currentId()) {
            app(SessionTimerService::class)->reconcile($id);
        }
    }

    public function assign(int $sessionId): void
    {
        app(CourtAssignmentService::class)->assign($sessionId, auth()->user());
        $this->dispatch('courts-updated');
        $this->dispatch('toast', message: 'Courts assigned. Let’s play.');
    }

    public function reshuffle(int $sessionId): void
    {
        $ids = GameMatch::where('session_id', $sessionId)->where('status', 'assigned')->pluck('id')->all();
        app(CourtAssignmentService::class)->reshuffle($sessionId, $ids, auth()->user());
        $this->dispatch('courts-updated');
        $this->dispatch('toast', message: 'Unstarted games reshuffled. Playing games preserved.');
    }

    public function extend(int $sessionId): void
    {
        $this->validate(['extension' => 'required|integer|between:1,1440']);
        app(OpenPlaySessionService::class)->extend($sessionId, $this->extension, auth()->user());
        $this->dispatch('toast', message: 'Session extended.');
    }

    public function end(int $sessionId): void
    {
        app(OpenPlaySessionService::class)->close($sessionId, auth()->user());
        $this->dispatch('session-ended', sessionId: $sessionId);
        $this->dispatch('courts-updated');
        $this->dispatch('toast', message: 'Session closing. Ongoing games can finish.');
    }

    public function addCourt(int $sessionId): void
    {
        app(OpenPlaySessionService::class)->addCourt($sessionId, $this->courtName, auth()->user());
        $this->courtName = '';
        $this->dispatch('toast', message: 'Court added.');
    }

    public function activate(int $id): void
    {
        app(OpenPlaySessionService::class)->activate($id, auth()->user());
        $this->dispatch('toast', message: 'Session started. Check in your players.');
    }

    public function cancelDraft(int $id): void
    {
        app(OpenPlaySessionService::class)->cancel($id, auth()->user());
    }

    private function currentId(): ?int
    {
        return OpenPlaySession::whereIn('status', ['active', 'closing'])->value('id');
    }

    public function render()
    {
        $session = OpenPlaySession::whereIn('status', ['active', 'closing'])->with(['courts', 'memberships'])->first();
        $counts = $session ? $session->memberships->countBy('status') : collect();
        $filter = $session ? new StatisticsFilter('current_session', $session->id) : new StatisticsFilter;

        return view('livewire.dashboard', ['session' => $session, 'counts' => $counts, 'playerCount' => Player::where('is_active', true)->count(), 'drafts' => OpenPlaySession::where('status', 'draft')->latest()->get(), 'rankings' => app(LeaderboardService::class)->rank($filter), 'recentGames' => GameMatch::with(['court', 'participants.player'])->where('status', 'completed')->latest('ended_at')->limit(5)->get(), 'previous' => OpenPlaySession::where('status', 'completed')->latest('ended_at')->first()])->layout('components.layouts.app', ['title' => request()->routeIs('open-play') ? 'Open Play' : 'Session overview']);
    }
}
