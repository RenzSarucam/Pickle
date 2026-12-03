<?php
namespace App\Livewire;

use App\Models\{OpenPlaySession,Player,GameMatch};
use App\Services\{OpenPlaySessionService,CourtAssignmentService,SessionTimerService,QueueService,LeaderboardService};
use App\Data\StatisticsFilter;
use Livewire\Component;

class Dashboard extends Component
{
    public int $extension=15;
    public string $courtName='';
    public function refreshSession():void { if($id=$this->currentId()) app(SessionTimerService::class)->reconcile($id); }
    public function assign():void { app(CourtAssignmentService::class)->assign($this->requireCurrent(),auth()->user()); $this->dispatch('courts-updated'); $this->dispatch('toast',message:'Courts assigned. Let’s play.'); }
    public function reshuffle():void { $id=$this->requireCurrent(); $ids=GameMatch::where('session_id',$id)->where('status','assigned')->pluck('id')->all(); app(CourtAssignmentService::class)->reshuffle($id,$ids,auth()->user()); $this->dispatch('courts-updated'); $this->dispatch('toast',message:'Unstarted games reshuffled. Playing games preserved.'); }
    public function extend():void { $this->validate(['extension'=>'required|integer|between:1,1440']); app(OpenPlaySessionService::class)->extend($this->requireCurrent(),$this->extension,auth()->user()); $this->dispatch('toast',message:'Session extended.'); }
    public function end():void { app(OpenPlaySessionService::class)->close($this->requireCurrent(),auth()->user()); $this->dispatch('courts-updated'); $this->dispatch('toast',message:'Session closing. Ongoing games can finish.'); }
    public function addCourt():void { app(OpenPlaySessionService::class)->addCourt($this->requireCurrent(),$this->courtName,auth()->user()); $this->courtName=''; $this->dispatch('toast',message:'Court added.'); }
    public function activate(int $id):void { app(OpenPlaySessionService::class)->activate($id,auth()->user()); $this->dispatch('toast',message:'Session started. Check in your players.'); }
    public function cancelDraft(int $id):void { app(OpenPlaySessionService::class)->cancel($id,auth()->user()); }
    private function currentId():?int { return OpenPlaySession::whereIn('status',['active','closing'])->value('id'); }
    private function requireCurrent():int { $id=$this->currentId(); if(!$id) throw \Illuminate\Validation\ValidationException::withMessages(['session'=>'No current session.']); return $id; }
    public function render()
    {
        $session=OpenPlaySession::whereIn('status',['active','closing'])->with(['courts.activeMatch.game.participants.player','memberships'])->first();
        $counts=$session?$session->memberships->countBy('status'):collect();
        $filter=$session?new StatisticsFilter('current_session',$session->id):new StatisticsFilter();
        return view('livewire.dashboard',['session'=>$session,'counts'=>$counts,'playerCount'=>Player::where('is_active',true)->count(),'drafts'=>OpenPlaySession::where('status','draft')->latest()->get(),'rankings'=>app(LeaderboardService::class)->rank($filter),'recentGames'=>GameMatch::with(['court','participants.player'])->where('status','completed')->latest('ended_at')->limit(5)->get(),'previous'=>OpenPlaySession::where('status','completed')->latest('ended_at')->first()])->layout('components.layouts.app',['title'=>request()->routeIs('open-play')?'Open Play':'Session overview']);
    }
}
