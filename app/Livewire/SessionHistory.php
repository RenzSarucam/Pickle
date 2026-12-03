<?php

namespace App\Livewire;

use App\Models\OpenPlaySession;
use Livewire\Component;
use Livewire\WithPagination;

class SessionHistory extends Component
{
    use WithPagination;

    public string $search = '';

    public string $status = '';

    public string $dateFrom = '';

    public string $dateTo = '';

    public function updated($name): void
    {
        if (in_array($name, ['search', 'status', 'dateFrom', 'dateTo'])) {
            $this->resetPage();
        }
    }

    public function render()
    {
        return view('livewire.session-history', ['sessions' => OpenPlaySession::withCount(['courts', 'memberships', 'matches as completed_games_count' => fn ($q) => $q->where('status', 'completed')])->when($this->search, fn ($q) => $q->where('name', 'like', '%'.$this->search.'%'))->when($this->status, fn ($q) => $q->where('status', $this->status))->when($this->dateFrom, fn ($q) => $q->where('session_date', '>=', $this->dateFrom))->when($this->dateTo, fn ($q) => $q->where('session_date', '<=', $this->dateTo))->latest('session_date')->paginate(12)])->layout('components.layouts.app', ['title' => 'Session history']);
    }
}
