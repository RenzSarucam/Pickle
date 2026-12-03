<?php

namespace App\Livewire;

use App\Data\StatisticsFilter;
use App\Models\OpenPlaySession;
use App\Services\AttendanceService;
use App\Services\QueueService;
use App\Services\ShuffleService;
use App\Services\StatisticsService;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class WaitingQueue extends Component
{
    #[Locked]
    public ?int $sessionId = null;

    public bool $fullPage = false;

    public function mount(): void
    {
        $this->sessionId ??= OpenPlaySession::whereIn('status', ['active', 'closing'])->value('id');
    }

    public function out(int $playerId): void
    {
        app(AttendanceService::class)->checkOut($this->sessionId, $playerId, auth()->user());
        $this->dispatch('courts-updated');
    }

    public function rest(int $playerId): void
    {
        app(AttendanceService::class)->rest($this->sessionId, $playerId, auth()->user());
        $this->dispatch('courts-updated');
    }

    public function resume(int $playerId): void
    {
        app(AttendanceService::class)->resume($this->sessionId, $playerId, auth()->user());
        $this->dispatch('courts-updated');
    }

    #[On('courts-updated')]
    public function refreshQueue(): void {}

    public function render()
    {
        $s = $this->sessionId ? OpenPlaySession::find($this->sessionId) : null;
        $queue = $s ? app(QueueService::class)->eligible($s->id) : collect();
        $next = $s ? app(ShuffleService::class)->select($queue->map(fn ($q) => ['player_id' => $q->player_id, 'skill_rating' => $q->player->skill_rating, 'bypass_count' => $q->bypass_count])->all(), $s->shuffle_mode) : [];
        $view = view('livewire.waiting-queue', ['session' => $s, 'queue' => $queue, 'nextIds' => array_column($next, 'player_id'), 'stats' => $s ? app(StatisticsService::class)->players(new StatisticsFilter('current_session', $s->id))->keyBy('player_id') : collect(), 'resting' => $s ? $s->memberships()->with('player')->where('status', 'resting')->get() : collect()]);

        return $this->fullPage ? $view->layout('components.layouts.app', ['title' => 'Waiting queue']) : $view;
    }
}
