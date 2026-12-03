<?php

namespace App\Livewire;

use App\Services\LeaderboardService;
use Livewire\Component;

class Leaderboard extends Component
{
    use Concerns\WithStatisticsFilters;

    public function render()
    {
        return view('livewire.leaderboard', ['rankings' => app(LeaderboardService::class)->rank($this->filter())])->layout('components.layouts.app', ['title' => 'Leaderboard']);
    }
}
