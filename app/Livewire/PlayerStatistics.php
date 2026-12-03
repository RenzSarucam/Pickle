<?php

namespace App\Livewire;

use App\Models\Player;
use App\Services\StatisticsService;
use Livewire\Attributes\Locked;
use Livewire\Component;

class PlayerStatistics extends Component
{
    use Concerns\WithStatisticsFilters;

    #[Locked]
    public int $playerId;

    public function mount(Player $player): void
    {
        $this->playerId = $player->id;
    }

    public function render()
    {
        return view('livewire.player-statistics', ['profile' => app(StatisticsService::class)->player($this->playerId, $this->filter())])->layout('components.layouts.app', ['title' => 'Player profile']);
    }
}
