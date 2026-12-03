<?php
namespace Tests\Concurrency;

use App\Models\{User,Player,OpenPlaySession,GameMatch,ActiveMatchAssignment,ActiveCourtMatch,PlayerQueue};
use App\Services\{OpenPlaySessionService,AttendanceService,CourtAssignmentService,MatchService,PlayerService};
use Symfony\Component\Process\Process;
use Tests\TestCase;

class SessionConcurrencyTest extends TestCase
{
    public function test_process_races_preserve_activation_assignment_results_and_swaps():void
    {
        $this->assertSame('mysql',config('database.default'));
        $actor=User::create(['name'=>'Concurrency test','email'=>bin2hex(random_bytes(8)).'@example.test','password'=>bin2hex(random_bytes(16)),'role'=>'admin','is_active'=>true]);
        $sessions=app(OpenPlaySessionService::class); $input=['name'=>'Race fixture','session_date'=>'2026-12-06','start_time'=>'17:00'];
        $one=$sessions->create($input,$actor); $two=$sessions->create($input,$actor);
        $results=$this->race([['action'=>'activate','id'=>$one->id],['action'=>'activate','id'=>$two->id]],$actor->id);
        $this->assertSame(['accepted','rejected'],$results);
        $this->assertSame(1,OpenPlaySession::whereIn('status',['active','closing'])->count());
        $s=OpenPlaySession::where('status','active')->firstOrFail(); $ids=[];
        for($i=0;$i<18;$i++) $ids[]=app(PlayerService::class)->create(['full_name'=>'Race player '.$i,'skill_rating'=>($i%5)+1],$actor)->id;
        app(AttendanceService::class)->checkIn($s->id,$ids,$actor);
        $this->race([['action'=>'assign','id'=>$s->id],['action'=>'assign','id'=>$s->id]],$actor->id);
        $this->assertSame(12,ActiveMatchAssignment::where('session_id',$s->id)->count()); $this->assertSame(3,ActiveCourtMatch::whereIn('court_id',$s->courts()->select('id'))->count());
        $g=$s->matches()->orderBy('id')->first(); app(MatchService::class)->start($g->id,$actor);
        $results=$this->race([['action'=>'complete','id'=>$g->id],['action'=>'complete','id'=>$g->id]],$actor->id);
        $this->assertSame(['accepted','rejected'],$results); $this->assertSame(1,$s->matches()->where('status','completed')->count()); $this->assertSame(4,$s->matches()->count());
        $this->assertSame(12,ActiveMatchAssignment::where('session_id',$s->id)->count()); $this->assertSame(6,PlayerQueue::where('session_id',$s->id)->count());
        $g=$s->matches()->where('status','assigned')->first(); $part=$g->participants()->first(); $replacement=PlayerQueue::where('session_id',$s->id)->first();
        $this->race([['action'=>'start','id'=>$g->id],['action'=>'swap','id'=>$part->id,'other'=>$replacement->player_id]],$actor->id);
        $this->assertSame('in_progress',$g->fresh()->status); $this->assertSame(4,$g->participants()->distinct()->count('player_id'));
        $this->assertSame(12,ActiveMatchAssignment::where('session_id',$s->id)->distinct()->count('player_id'));
        $sessions->close($s->id,$actor); foreach($s->matches()->where('status','in_progress')->get() as $ongoing) app(MatchService::class)->abandon($ongoing->id,'Concurrency fixture cleanup',$actor);
        $this->assertSame('completed',$s->fresh()->status);
    }
    private function race(array $actions,int $actor):array
    {
        $directory=base_path('.runtime/races/'.bin2hex(random_bytes(8))); mkdir($directory,0700,true); $go=$directory.'/go'; $workers=[];
        foreach($actions as $i=>$action) { $process=new Process([PHP_BINARY,base_path('tests/Support/concurrent-action.php')],base_path(),null,json_encode([...$action,'actor'=>$actor,'ready'=>$directory.'/'.$i,'go'=>$go])); $process->setTimeout(30); $process->start(); $workers[]=$process; }
        $deadline=microtime(true)+20;
        while(!file_exists($directory.'/0') || !file_exists($directory.'/1')) { if(microtime(true)>$deadline) { foreach($workers as $worker) $worker->stop(); $this->fail('Concurrency barrier timed out'); } usleep(1000); clearstatcache(); }
        touch($go); $results=[];
        foreach($workers as $worker) { $worker->wait(); $this->assertTrue($worker->isSuccessful(),$worker->getErrorOutput().$worker->getOutput()); $results[]=trim($worker->getOutput()); }
        sort($results); return $results;
    }
}
