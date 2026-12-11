<?php

namespace App\Livewire;

use App\Models\OpenPlaySession;
use App\Models\Player;
use App\Services\AttendanceService;
use App\Services\PlayerService;
use App\Services\StaffAccess;
use App\Support\Media;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class PlayerManager extends Component
{
    use WithFileUploads,WithPagination;

    public string $search = '';

    public string $skill = '';

    public string $status = 'active';

    public string $fullName = '';

    public string $nickname = '';

    public string $notes = '';

    public int $skillRating = 3;

    public ?int $editingId = null;

    public bool $showForm = false;

    public bool $showArchive = false;

    #[Locked]
    public ?int $archivePlayerId = null;

    #[Locked]
    public string $archivePlayerName = '';

    public $photo;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedSkill(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function add(): void
    {
        $this->reset(['editingId', 'fullName', 'nickname', 'notes', 'photo']);
        $this->skillRating = 3;
        $this->resetValidation();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        StaffAccess::authorize(auth()->user(), true);
        $p = Player::findOrFail($id);
        $this->editingId = $id;
        $this->fullName = $p->full_name;
        $this->nickname = $p->nickname ?? '';
        $this->notes = $p->notes ?? '';
        $this->skillRating = $p->skill_rating;
        $this->photo = null;
        $this->resetValidation();
        $this->showForm = true;
    }

    public function save(): void
    {
        StaffAccess::authorize(auth()->user(), $this->editingId !== null);
        $data = ['full_name' => $this->fullName, 'nickname' => $this->nickname, 'skill_rating' => $this->skillRating, 'notes' => $this->notes];
        $storedPath = null;
        try {
            if ($this->photo) {
                $this->validate(['photo' => 'image|mimes:jpg,jpeg,png,webp|max:2048|dimensions:max_width=4096,max_height=4096']);
                $storedPath = $this->photo->store('players', Media::disk());
                $data['profile_photo'] = $storedPath;
            }
            $service = app(PlayerService::class);
            if ($this->editingId) {
                $service->update($this->editingId, $data, auth()->user());
            } else {
                $service->create($data, auth()->user());
            }
        } catch (\Throwable $error) {
            if ($storedPath) {
                Storage::disk(Media::disk())->delete($storedPath);
            }
            throw $error;
        }
        $this->showForm = false;
        $this->reset(['fullName', 'nickname', 'notes', 'editingId', 'photo']);
        $this->dispatch('toast', message: 'Player saved.');
    }

    public function beginArchive(int $id): void
    {
        StaffAccess::authorize(auth()->user(), true);
        $player = Player::findOrFail($id);
        $this->resetValidation('archive');
        $this->archivePlayerId = $player->id;
        $this->archivePlayerName = $player->full_name;
        $this->showArchive = true;
    }

    public function confirmArchive(): void
    {
        StaffAccess::authorize(auth()->user(), true);
        if (! $this->showArchive || $this->archivePlayerId === null) {
            return;
        }

        $this->resetValidation('archive');
        try {
            $this->archive($this->archivePlayerId);
        } catch (ValidationException $error) {
            $this->addError('archive', $error->validator->errors()->first());

            return;
        }

        $this->showArchive = false;
        $this->reset(['archivePlayerId', 'archivePlayerName']);
    }

    public function archive(int $id): void
    {
        app(PlayerService::class)->archive($id, auth()->user());
        $this->dispatch('toast', message: 'Player archived. Their history is preserved.');
    }

    public function restore(int $id): void
    {
        app(PlayerService::class)->restore($id, auth()->user());
        $this->dispatch('toast', message: 'Player restored to the active list.');
        $this->dispatch('player-restored');
    }

    public function attendance(int $id, string $action, int $sessionId): void
    {
        $s = OpenPlaySession::findOrFail($sessionId);
        $a = app(AttendanceService::class);
        match ($action) {
            'in' => $a->checkIn($s->id, [$id], auth()->user()), 'out' => $a->checkOut($s->id, $id, auth()->user()), 'rest' => $a->rest($s->id, $id, auth()->user()), 'resume' => $a->resume($s->id, $id, auth()->user()), default => abort(422)
        };
        $this->dispatch('toast', message: 'Player availability updated.');
    }

    public function render()
    {
        $players = Player::query()->when($this->search, fn ($q) => $q->where(fn ($q) => $q->where('full_name', 'like', '%'.$this->search.'%')->orWhere('nickname', 'like', '%'.$this->search.'%')))->when($this->skill, fn ($q) => $q->where('skill_rating', $this->skill))->when($this->status !== 'all', fn ($q) => $q->where('is_active', $this->status === 'active'))->orderBy('full_name')->paginate(16);
        $session = OpenPlaySession::whereIn('status', ['active', 'closing'])->first();
        $photoPath = $this->editingId ? Player::find($this->editingId)?->profile_photo : null;
        $currentPhoto = $photoPath ? Media::url($photoPath) : '';

        return view('livewire.player-manager', ['players' => $players, 'currentPhoto' => $currentPhoto, 'session' => $session, 'members' => $session ? $session->memberships->keyBy('player_id') : collect(), 'duplicate' => $this->fullName !== '' && Player::where('full_name', trim($this->fullName))->when($this->editingId, fn ($q) => $q->where('id', '!=', $this->editingId))->exists()])->layout('components.layouts.app', ['title' => 'Players']);
    }
}
