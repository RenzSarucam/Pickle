<?php

namespace App\Livewire;

use App\Models\GameMatch;
use App\Models\OpenPlaySession;
use App\Services\MatchService;
use App\Services\StaffAccess;
use Carbon\Carbon;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class GameHistory extends Component
{
    use WithPagination;

    public string $search = '';

    public string $status = '';

    public string $sessionFilter = '';

    public string $dateFrom = '';

    public string $dateTo = '';

    public string $reason = '';

    #[Locked]
    public ?int $correctionId = null;

    public bool $showCorrection = false;

    public $scoreA = '';

    public $scoreB = '';

    public function updated($name): void
    {
        if (in_array($name, ['search', 'status', 'sessionFilter', 'dateFrom', 'dateTo'])) {
            $this->resetPage();
        }
    }

    public function editResult(int $id): void
    {
        StaffAccess::authorize(auth()->user(), true);
        $g = GameMatch::where('status', 'completed')->findOrFail($id);
        $this->correctionId = $id;
        $this->scoreA = $g->team_a_score;
        $this->scoreB = $g->team_b_score;
        $this->reason = '';
        $this->showCorrection = true;
    }

    public function correct(): void
    {
        $this->validate(['scoreA' => 'required|integer|min:0|max:999', 'scoreB' => 'required|integer|min:0|max:999', 'reason' => 'required|string|min:3|max:2000']);
        app(MatchService::class)->correct($this->correctionId, (int) $this->scoreA, (int) $this->scoreB, $this->reason, auth()->user());
        $this->showCorrection = false;
        $this->dispatch('toast', message: 'Result corrected and audited. Statistics updated.');
    }

    public function render()
    {
        $q = GameMatch::with(['session', 'court', 'participants.player', 'audits'])->when($this->search, fn ($q) => $q->whereHas('participants.player', fn ($p) => $p->where('full_name', 'like', '%'.$this->search.'%')))->when($this->status, fn ($q) => $q->where('status', $this->status))->when($this->sessionFilter, fn ($q) => $q->where('session_id', $this->sessionFilter));
        if ($this->dateFrom) {
            $q->whereRaw('COALESCE(ended_at, assigned_at) >= ?', [Carbon::parse($this->dateFrom, 'Asia/Manila')->startOfDay()->utc()]);
        }
        if ($this->dateTo) {
            $q->whereRaw('COALESCE(ended_at, assigned_at) < ?', [Carbon::parse($this->dateTo, 'Asia/Manila')->addDay()->startOfDay()->utc()]);
        }

        return view('livewire.game-history', ['games' => $q->latest('id')->paginate(15), 'sessions' => OpenPlaySession::latest()->get(['id', 'name'])])->layout('components.layouts.app',['title' => 'Game history']);
    }
}
