<?php

namespace App\Livewire;

use App\Models\Player;
use App\Services\AttendanceService;
use Livewire\Attributes\Locked;
use Livewire\Component;

class PlayerCheckIn extends Component
{
    #[Locked]
    public int $sessionId;

    public string $search = '';

    public array $selected = [];

    public bool $showQuick = false;

    public string $quickName = '';

    public int $quickRating = 3;

    public function quickRegister(): void
    {
        $this->validate(['quickName' => 'required|string|max:150', 'quickRating' => 'required|integer|between:1,5']);
        app(AttendanceService::class)->registerAndCheckIn($this->sessionId, ['full_name' => $this->quickName, 'skill_rating' => $this->quickRating], auth()->user());
        $this->quickName = '';
        $this->showQuick = false;
        $this->dispatch('courts-updated');
        $this->dispatch('toast', message: 'Player registered and checked in.');
    }

    public function checkIn(): void
    {
        $this->validate(['selected' => 'required|array|min:1', 'selected.*' => 'integer|exists:players,id']);
        app(AttendanceService::class)->checkIn($this->sessionId, $this->selected, auth()->user());
        $this->selected = [];
        $this->dispatch('courts-updated');
        $this->dispatch('toast', message: 'Players checked in.');
    }

    public function render()
    {
        return view('livewire.player-check-in', ['players' => Player::where('is_active', true)->where('full_name', 'like', '%'.$this->search.'%')->whereDoesntHave('memberships', fn ($q) => $q->where('session_id', $this->sessionId)->where('status', '!=', 'checked_out'))->orderBy('full_name')->limit(100)->get()]);
    }
}
