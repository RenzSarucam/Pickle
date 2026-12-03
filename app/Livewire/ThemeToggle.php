<?php

namespace App\Livewire;

use App\Models\UserPreference;
use App\Services\StaffAccess;
use Livewire\Component;

class ThemeToggle extends Component
{
    public function saveTheme(string $theme): void
    {
        StaffAccess::authorize(auth()->user());
        abort_unless(in_array($theme, ['dark', 'light'], true), 422);
        UserPreference::updateOrCreate(['user_id' => auth()->id()], ['theme' => $theme]);
    }

    public function render()
    {
        return view('livewire.theme-toggle');
    }
}
