<?php
namespace Tests\Feature;
use Tests\Support\DomainTestCase;
use App\Models\GameMatch;
use App\Services\{CourtAssignmentService,MatchService};
use App\Livewire\CourtCard;
use Livewire\Livewire;

class StaleResultTest extends DomainTestCase
{
    public function test_open_score_dialog_remains_bound_to_its_original_game_after_rotation():void
    {
        $s=$this->sessionWithPlayers(8,1); app(CourtAssignmentService::class)->assign($s->id,$this->actor); $g=GameMatch::first(); $matches=app(MatchService::class); $matches->start($g->id,$this->actor);
        $stale=Livewire::test(CourtCard::class,['courtId'=>$g->court_id])->set('showResult',true)->set('scoreA',11)->set('scoreB',7);
        $matches->complete($g->id,11,9,$this->actor); $next=GameMatch::where('status','assigned')->firstOrFail(); $matches->start($next->id,$this->actor);
        $stale->call('score')->assertHasErrors('match');
        $this->assertSame('in_progress',$next->fresh()->status); $this->assertNull($next->fresh()->team_a_score); $this->assertSame(9,$g->fresh()->team_b_score);
    }
}
