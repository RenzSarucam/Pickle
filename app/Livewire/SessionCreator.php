<?php

namespace App\Livewire;

use App\Models\Setting;
use App\Services\OpenPlaySessionService;
use Livewire\Component;

class SessionCreator extends Component
{
    public string $name = '';

    public string $venue = '';

    public string $sessionDate = '';

    public string $startTime = '17:00';

    public string $shuffleMode = 'balanced';

    public string $notes = '';

    public string $courtNames = '';

    public int $hours = 3;

    public int $minutes = 0;

    public int $courtCount = 3;

    public int $targetScore = 11;

    public bool $winByTwo = true;

    public bool $capAllowsOne = false;

    public $scoreCap = null;

    public function mount(): void
    {
        $this->sessionDate = now('Asia/Manila')->format('Y-m-d');
        $defaults = json_decode(Setting::where('key', 'defaults')->value('value') ?? '{}', true);
        $this->courtCount = $defaults['court_count'] ?? 3;
        $this->hours = intdiv($defaults['duration_minutes'] ?? 180, 60);
        $this->minutes = ($defaults['duration_minutes'] ?? 180) % 60;
        $this->targetScore = $defaults['target_score'] ?? 11;
        $this->shuffleMode = $defaults['shuffle_mode'] ?? 'balanced';
    }

    public function save(): void
    {
        $this->validate(['hours' => 'integer|between:0,24', 'minutes' => 'integer|between:0,59', 'scoreCap' => 'nullable|integer|min:11|max:999']);
        $s = app(OpenPlaySessionService::class)->create(['name' => $this->name, 'venue_name' => $this->venue, 'session_date' => $this->sessionDate, 'start_time' => $this->startTime, 'duration_minutes' => $this->hours * 60 + $this->minutes, 'court_count' => $this->courtCount, 'target_score' => $this->targetScore, 'win_by_two' => $this->winByTwo, 'score_cap' => $this->scoreCap ?: null, 'cap_allows_one_point_win' => $this->capAllowsOne, 'shuffle_mode' => $this->shuffleMode, 'notes' => $this->notes, 'court_names' => array_values(array_filter(array_map('trim', explode("\n", $this->courtNames))))], auth()->user());
        session()->flash('notice', 'Session draft created. Start it when your community is ready.');
        $this->redirect('/');
    }

    public function render()
    {
        return view('livewire.session-creator')->layout('components.layouts.app', ['title' => 'New session']);
    }
}
