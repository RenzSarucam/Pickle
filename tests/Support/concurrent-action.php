<?php
$root=dirname(__DIR__,2);
require $root.'/vendor/autoload.php';
if(getenv('DB_CONNECTION')!=='mysql' || !str_ends_with(getenv('DB_DATABASE')?:'', '_test')) exit(3);
$input=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
$app=require $root.'/bootstrap/app.php'; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
touch($input['ready']); $deadline=microtime(true)+20;
while(!file_exists($input['go'])) { if(microtime(true)>$deadline) exit(4); usleep(1000); clearstatcache(); }
try {
    $actor=App\Models\User::findOrFail($input['actor']);
    match($input['action']) {
        'activate'=>app(App\Services\OpenPlaySessionService::class)->activate($input['id'],$actor),
        'assign'=>app(App\Services\CourtAssignmentService::class)->assign($input['id'],$actor),
        'complete'=>app(App\Services\MatchService::class)->complete($input['id'],11,7,$actor),
        'start'=>app(App\Services\MatchService::class)->start($input['id'],$actor),
        'swap'=>app(App\Services\CourtAssignmentService::class)->swap($input['id'],$input['other'],$actor),
    };
    echo 'accepted';
} catch(Illuminate\Validation\ValidationException) { echo 'rejected'; }
