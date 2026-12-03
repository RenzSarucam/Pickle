<?php
namespace Tests\Feature;
use Tests\Support\DomainTestCase;
use Livewire\Livewire;
use App\Models\{Player,GameMatch,SessionPlayer};
use App\Livewire\{PlayerCheckIn,Dashboard,Leaderboard};

class OperationalUiTest extends DomainTestCase
{
    public function test_quick_registration_checks_player_in_directly():void
    {
        $s=$this->sessionWithPlayers(3,1);
        Livewire::test(PlayerCheckIn::class,['sessionId'=>$s->id])->set('quickName','Fresh Player')->set('quickRating',2)->call('quickRegister')->assertHasNoErrors();
        $player=Player::where('full_name','Fresh Player')->firstOrFail(); $this->assertDatabaseHas('session_players',['player_id'=>$player->id,'session_id'=>$s->id,'status'=>'waiting']);
    }
    public function test_custom_filter_opens_with_a_valid_default_range():void
    {
        Livewire::test(Leaderboard::class)->set('period','custom')->assertHasNoErrors()->assertSee('Through');
    }
    public function test_reshuffle_releases_only_unstarted_games():void
    {
        $s=$this->sessionWithPlayers(8,2); app(\App\Services\CourtAssignmentService::class)->assign($s->id,$this->actor); $games=GameMatch::get();
        app(\App\Services\MatchService::class)->start($games[0]->id,$this->actor);
        Livewire::test(Dashboard::class)->call('reshuffle')->assertHasNoErrors();
        $this->assertSame('in_progress',$games[0]->fresh()->status); $this->assertSame('cancelled',$games[1]->fresh()->status);
        $this->assertSame(1,GameMatch::where('status','assigned')->count());
    }
}
