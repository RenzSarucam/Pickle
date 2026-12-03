<?php
namespace App\Livewire;

use App\Models\{Court,GameMatch,Player,SessionPlayer};
use App\Services\{MatchService,CourtAssignmentService,OpenPlaySessionService};
use Livewire\Attributes\{Locked,On};
use Livewire\Component;

class CourtCard extends Component
{
    #[Locked] public int $courtId;
    #[Locked] public ?int $resultMatchId=null;
    #[Locked] public ?int $reasonMatchId=null;
    public bool $showResult=false,$showSwap=false,$showReason=false;
    public $scoreA='', $scoreB='', $firstParticipant='', $secondPlayer='';
    public string $reason='';
    private function game():GameMatch { return Court::findOrFail($this->courtId)->activeMatch?->game??abort(404); }
    public function mount(int $courtId):void { $this->courtId=$courtId; $this->resultMatchId=Court::findOrFail($courtId)->activeMatch?->match_id; }
    private function scopedGame(int $id):GameMatch { return GameMatch::where('court_id',$this->courtId)->findOrFail($id); }
    public function start(int $matchId):void { $this->scopedGame($matchId); app(MatchService::class)->start($matchId,auth()->user()); $this->dispatch('courts-updated'); }
    public function openResult(int $matchId):void { $this->scopedGame($matchId); $this->resultMatchId=$matchId; $this->reset(['scoreA','scoreB']); $this->resetValidation(); $this->showResult=true; }
    public function openReason(int $matchId):void { $this->scopedGame($matchId); $this->reasonMatchId=$matchId; $this->reason=''; $this->resetValidation(); $this->showReason=true; }
    public function score():void { $this->validate(['scoreA'=>'required|integer|min:0|max:999','scoreB'=>'required|integer|min:0|max:999']); $g=$this->scopedGame($this->resultMatchId??0); app(MatchService::class)->complete($g->id,(int)$this->scoreA,(int)$this->scoreB,auth()->user()); $this->showResult=false; $this->reset(['scoreA','scoreB']); $this->dispatch('courts-updated'); $this->dispatch('toast',message:'Result saved. Next players assigned fairly.'); }
    public function swap():void { $this->validate(['firstParticipant'=>'required|integer','secondPlayer'=>'required|integer']); $g=$this->game(); abort_unless($g->participants()->whereKey($this->firstParticipant)->exists(),403); app(CourtAssignmentService::class)->swap((int)$this->firstParticipant,(int)$this->secondPlayer,auth()->user()); $this->showSwap=false; $this->dispatch('courts-updated'); }
    public function resolve():void { $this->validate(['reason'=>'required|string|min:3|max:2000']); $g=$this->scopedGame($this->reasonMatchId??0); if($g->status==='assigned') app(CourtAssignmentService::class)->cancel($g->id,$this->reason,auth()->user()); else app(MatchService::class)->abandon($g->id,$this->reason,auth()->user()); $this->showReason=false; $this->reason=''; $this->dispatch('courts-updated'); }
    public function disable():void { app(OpenPlaySessionService::class)->disableCourt($this->courtId,auth()->user()); $this->dispatch('courts-updated'); }
    #[On('courts-updated')] public function refreshCourt():void {}
    public function render()
    {
        $court=Court::with('activeMatch.game.participants.player')->findOrFail($this->courtId); $game=$court->activeMatch?->game;
        return view('livewire.court-card',['court'=>$court,'game'=>$game,'resultGame'=>$this->resultMatchId?GameMatch::with('participants.player')->find($this->resultMatchId):$game,'replacements'=>Player::whereIn('id',SessionPlayer::where('session_id',$court->session_id)->whereIn('status',['waiting','assigned'])->select('player_id'))->orderBy('full_name')->get()]);
    }
}
