<?php

namespace App\Livewire;

use App\Models\Setting;
use App\Models\User;
use App\Services\StaffAccess;
use App\Services\StaffAccountService;
use App\Support\Media;
use Livewire\Component;
use Livewire\WithFileUploads;

class SettingsManager extends Component
{
    use WithFileUploads;

    public string $staffName = '';

    public string $staffEmail = '';

    public string $staffPassword = '';

    public string $defaultShuffle = 'balanced';

    public ?int $editingStaff = null;

    public int $defaultCourts = 3;

    public int $defaultDuration = 180;

    public int $defaultTarget = 11;

    public $logo;

    public function mount(): void
    {
        $d = json_decode(Setting::where('key', 'defaults')->value('value') ?? '{}', true);
        $this->defaultCourts = $d['court_count'] ?? 3;
        $this->defaultDuration = $d['duration_minutes'] ?? 180;
        $this->defaultTarget = $d['target_score'] ?? 11;
        $this->defaultShuffle = $d['shuffle_mode'] ?? 'balanced';
    }

    public function saveStaff(): void
    {
        app(StaffAccountService::class)->save($this->editingStaff, ['name' => $this->staffName, 'email' => $this->staffEmail, 'password' => $this->staffPassword], auth()->user());
        $this->reset(['editingStaff', 'staffName', 'staffEmail', 'staffPassword']);
        $this->dispatch('toast', message: 'Facilitator account saved.');
    }

    public function editStaff(int $id): void
    {
        StaffAccess::authorize(auth()->user(), true);
        $u = User::where('role', 'facilitator')->findOrFail($id);
        $this->editingStaff = $id;
        $this->staffName = $u->name;
        $this->staffEmail = $u->email;
        $this->staffPassword = '';
    }

    public function toggleStaff(int $id): void
    {
        $u = User::findOrFail($id);
        app(StaffAccountService::class)->setActive($id, ! $u->is_active, auth()->user());
    }

    public function saveDefaults(): void
    {
        StaffAccess::authorize(auth()->user(), true);
        $this->validate(['defaultCourts' => 'integer|between:1,50', 'defaultDuration' => 'integer|between:1,1440', 'defaultTarget' => 'integer|in:11,15,21', 'defaultShuffle' => 'in:random,balanced,similar']);
        Setting::updateOrCreate(['key' => 'defaults'], ['value' => json_encode(['court_count' => $this->defaultCourts, 'duration_minutes' => $this->defaultDuration, 'target_score' => $this->defaultTarget, 'shuffle_mode' => $this->defaultShuffle])]);
        $this->dispatch('toast', message: 'Session defaults saved.');
    }

    public function saveLogo(): void
    {
        StaffAccess::authorize(auth()->user(), true);
        $this->validate(['logo' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048|dimensions:max_width=2048,max_height=2048']);
        $path = $this->logo->store('branding', Media::disk());
        Setting::updateOrCreate(['key' => 'logo'], ['value' => $path]);
        $this->logo = null;
        $this->dispatch('toast', message: 'Logo updated. Reload to see your new identity.');
    }

    public function render()
    {
        return view('livewire.settings-manager', ['staff' => auth()->user()->role === 'admin' ? User::orderBy('name')->get() : collect()])->layout('components.layouts.app', ['title' => 'Settings']);
    }
}
