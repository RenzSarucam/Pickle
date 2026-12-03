<?php

namespace App\Livewire;

use Livewire\Component;

class QueuePage extends Component
{
    public function render()
    {
        return view('livewire.queue-page')->layout('components.layouts.app', ['title' => 'Waiting queue']);
    }
}
