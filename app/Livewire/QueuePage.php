<?php

namespace App\Livewire;

use App\Models\OpenPlaySession;
use Livewire\Component;

class QueuePage extends Component
{
    public function render()
    {
        $sessionId = OpenPlaySession::whereIn('status', ['active', 'closing'])->value('id');

        return view('livewire.queue-page', ['sessionId' => $sessionId])->layout('components.layouts.app', ['title' => 'Waiting queue']);
    }
}
